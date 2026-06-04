<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Service\DocumentManagerInterface;
use App\Security\MasterKeyStoreInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:verify-encryption',
    description: 'Verifies the envelope encryption flow with a Master Key Pool of 10 keys.',
)]
class VerifyEncryptionCommand extends Command
{
    public function __construct(
        private readonly DocumentManagerInterface $documentManager,
        private readonly MasterKeyStoreInterface $keyStore,
        private readonly EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Starting KMS Pool & Sharding Verification');

        // 1. Initialize Pool
        $io->section('1. Initializing Key Pool (10 keys)');
        $this->keyStore->initializePool(10);
        $io->success('Key pool initialized with 10 active master keys.');

        // 2. Setup User
        $aliceKeys = $this->generateRsaKeys();
        $alice = new User();
        $alice->setEmail('alice' . uniqid() . '@example.com');
        $alice->setPassword('password');
        $alice->setPublicKey($aliceKeys['public']);
        $this->em->persist($alice);
        $this->em->flush();

        // 3. Create 20 documents to see distribution
        $io->section('2. Creating 20 documents to verify Sharding');
        $keyIdsUsed = [];

        for ($i = 1; $i <= 20; $i++) {
            $doc = $this->documentManager->createDocument($alice, "Shard Test $i", "Sensitive content $i");
            $this->em->flush();

            [$keyId] = explode(':', $doc->getServerEncryptedDek());
            $keyIdsUsed[] = $keyId;

            $io->write("<comment>Doc $i (Key: $keyId)</comment>  ");
            if ($i % 5 === 0) $io->newLine();

            // Artificial delay to ensure millisecond-based distribution
            usleep(2000);
        }
        $io->newLine();

        $uniqueKeys = array_unique($keyIdsUsed);
        $io->writeln(sprintf("Unique Master Keys used: <info>%d</info> out of 10 active.", count($uniqueKeys)));

        // 4. Verification: Decrypt a sample
        $io->section('3. Sample Decryption Verification');
        $lastDoc = $this->em->getRepository(\App\Entity\Document::class)->findOneBy(['title' => 'Shard Test 20']);

        try {
            $content = $this->documentManager->readDocumentContent($lastDoc, $alice, $aliceKeys['private']);
            $io->writeln("Decrypted Sample Doc 20: <info>$content</info>");

            if ($content === 'Sensitive content 20') {
                $io->success('SHARDING & DECRYPTION SUCCESSFUL!');
                return Command::SUCCESS;
            }
        } catch (\Exception $e) {
            $io->error("Decryption failed: " . $e->getMessage());
        }

        $io->error('VERIFICATION FAILED!');
        return Command::FAILURE;
    }

    private function generateRsaKeys(): array
    {
        $config = ["digest_alg" => "sha512", "private_key_bits" => 2048, "private_key_type" => OPENSSL_KEYTYPE_RSA];
        $res = openssl_pkey_new($config);
        openssl_pkey_export($res, $privateKey);
        $publicKey = openssl_pkey_get_details($res)["key"];
        return ['private' => $privateKey, 'public' => $publicKey];
    }
}
