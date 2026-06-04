<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Document;
use App\Entity\DocumentShare;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

class DocumentVoter extends Voter
{
    public const string VIEW = 'DOCUMENT_VIEW';
    public const string EDIT = 'DOCUMENT_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT])
            && $subject instanceof Document;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Document $document */
        $document = $subject;

        // Owner has full access
        if ($document->getOwner() === $user) {
            return true;
        }

        // Check shares
        foreach ($document->getShares() as $share) {
            if ($share->getSharedWith() === $user) {
                if ($attribute === self::VIEW) {
                    return true;
                }

                if ($attribute === self::EDIT && $share->getAccessLevel() === DocumentShare::LEVEL_EDIT) {
                    return true;
                }
            }
        }

        return false;
    }
}
