<?php

namespace App\Command;

use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\DepartmentRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:create',
    description: 'Cria um usuário no sistema (use para criar o primeiro usuário ROOT em produção).',
)]
class CreateUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $userRepository,
        private readonly DepartmentRepository $departmentRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::OPTIONAL, 'E-mail do usuário')
            ->addArgument('name', InputArgument::OPTIONAL, 'Nome completo')
            ->addOption('role', 'r', InputOption::VALUE_OPTIONAL, 'Papel (ROOT, ADMIN, AGENT, USER)', UserRole::ROOT->value)
            ->addOption('password', 'p', InputOption::VALUE_OPTIONAL, 'Senha (mínimo 8 caracteres)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = (string) ($input->getArgument('email') ?? $io->ask('E-mail do usuário'));
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $io->error('E-mail inválido.');

            return Command::FAILURE;
        }

        if ($this->userRepository->findOneBy(['email' => $email]) !== null) {
            $io->error(sprintf('Já existe um usuário com o e-mail "%s".', $email));

            return Command::FAILURE;
        }

        $name = (string) ($input->getArgument('name') ?? $io->ask('Nome completo'));
        if (trim($name) === '') {
            $io->error('O nome é obrigatório.');

            return Command::FAILURE;
        }

        $roleRaw = strtoupper((string) $input->getOption('role'));
        $role = UserRole::tryFrom($roleRaw);
        if ($role === null) {
            $io->error('Papel inválido. Use: ROOT, ADMIN, AGENT ou USER.');

            return Command::FAILURE;
        }

        $password = (string) ($input->getOption('password') ?? $io->askHidden('Senha (mínimo 8 caracteres)'));
        if (mb_strlen($password) < 8) {
            $io->error('A senha deve ter pelo menos 8 caracteres.');

            return Command::FAILURE;
        }

        $user = (new User())
            ->setEmail($email)
            ->setName($name)
            ->setRole($role)
            ->setDepartment($this->departmentRepository->findOneBy([]))
            ->setIsActive(true);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Usuário "%s" (%s) criado com sucesso!', $email, $role->value));

        return Command::SUCCESS;
    }
}
