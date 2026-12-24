<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:make-admin', 'Makes the account with this email an administrator')]
final class MakeAdminCommand
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument] string $email): int
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        if (!$user) {
            $io->error("No account has the email $email.");

            return Command::FAILURE;
        }
        $user->isAdmin = true;
        $this->em->flush();
        $io->success("$user->name is an administrator now.");

        return Command::SUCCESS;
    }
}
