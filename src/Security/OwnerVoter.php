<?php

namespace App\Security;

use App\Entity\Product;
use App\Entity\Shop;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** A shop and its products can be changed by their owner, and by an administrator. */
final class OwnerVoter extends Voter
{
    public const CHANGE = 'CHANGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::CHANGE === $attribute && ($subject instanceof Shop || $subject instanceof Product);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        $shop = $subject instanceof Product ? $subject->shop : $subject;

        return $user instanceof User && ($user->isAdmin || $shop->owner === $user);
    }
}
