<?php

namespace App\DataFixtures;

use App\Entity\AuditLog;
use App\Entity\Category;
use App\Entity\Department;
use App\Entity\Message;
use App\Entity\Notification;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use App\Enum\UserRole;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public const DEFAULT_PASSWORD = 'Senha@123';

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // Departments
        $deptData = [
            'E-commerce' => 'Operações de loja virtual, integrações e checkout.',
            'Comercial' => 'Equipe de vendas, propostas e relacionamento.',
            'Desenvolvedor' => 'Engenharia de software, APIs e infraestrutura.',
            'Estoque' => 'Logística, separação e controle de inventário.',
            'Suporte' => 'Atendimento geral N1/N2 aos colaboradores e clientes.',
        ];
        $departments = [];
        foreach ($deptData as $name => $desc) {
            $dept = (new Department())
                ->setName($name)
                ->setDescription($desc);
            $manager->persist($dept);
            $departments[$name] = $dept;
        }

        // Categories
        $catData = [
            ['Hardware', 'Suporte'],
            ['Software', 'Desenvolvedor'],
            ['Acesso/Senha', 'Suporte'],
            ['Rede', 'Desenvolvedor'],
            ['Financeiro', 'Comercial'],
        ];
        $categories = [];
        foreach ($catData as [$name, $deptName]) {
            $cat = (new Category())
                ->setName($name)
                ->setDepartment($departments[$deptName])
                ->setIsActive(true);
            $manager->persist($cat);
            $categories[] = $cat;
        }

        // Users (DEV/TEST ONLY — production uses bin/console app:user:create)
        $root = $this->createUser('Root Sistema', 'root@helpdesk.local', UserRole::ROOT, $departments['Desenvolvedor']);
        $admin = $this->createUser('Ana Administradora', 'admin@helpdesk.local', UserRole::ADMIN, $departments['Suporte']);
        $agent = $this->createUser('Carlos Agente', 'agente@helpdesk.local', UserRole::AGENT, $departments['Suporte']);
        $user = $this->createUser('Mariana Usuária', 'usuario@helpdesk.local', UserRole::USER, $departments['Comercial']);

        foreach ([$root, $admin, $agent, $user] as $u) {
            $manager->persist($u);
        }

        $subjects = [
            'Erro 500 ao finalizar pedido no checkout',
            'Solicitação de acesso ao ERP financeiro',
            'Computador da recepção não liga',
            'Lentidão na VPN durante home office',
            'Divergência no estoque do SKU-4092',
            'Atualização de senha do e-mail corporativo',
            'Impressora fiscal sem comunicação',
            'Falha na integração de frete dos Correios',
            'Relatório de vendas mensal não exporta CSV',
            'Configurar novo monitor na estação 12',
            'Bloqueio inesperado de conta no CRM',
            'Queda intermitente no Wi-Fi do 2º andar',
            'Estorno duplicado na fatura #8831',
            'Instalação do Docker Desktop no notebook',
            'Cupom de desconto não aplica no carrinho',
            'Troca de teclado com teclas falhando',
            'Dúvida sobre permissões do módulo de pedidos',
            'API de pagamento retornando timeout',
            'Backup diário não enviou confirmação',
            'Criar usuário para novo analista comercial',
            'Certificado SSL próximo do vencimento',
            'Scanner de código de barras desconfigurado',
            'Planilha de comissão com fórmula quebrada',
            'Acesso à base de conhecimento interna',
            'Webhook de nota fiscal não disparou',
            'Headset com ruído durante chamadas',
            'Dashboard de métricas exibindo cache antigo',
            'Resetar autenticação de dois fatores',
            'Ajustar layout do e-mail de boas-vindas',
            'Erro ao anexar PDF maior que 2 MB',
        ];

        $statuses = TicketStatus::cases();
        $priorities = TicketPriority::cases();
        $now = new \DateTimeImmutable();

        foreach ($subjects as $idx => $subject) {
            $daysAgo = 29 - ($idx % 28);
            $createdAt = $now->modify(sprintf('-%d days -%d hours', $daysAgo, ($idx * 3) % 12));
            $priority = $priorities[$idx % count($priorities)];
            $status = $statuses[$idx % count($statuses)];

            // Force some recent tickets to stay open and a few to be clearly overdue
            if ($idx < 5) {
                $status = TicketStatus::IN_ANALYSIS;
                $priority = $idx % 2 === 0 ? TicketPriority::URGENT : TicketPriority::HIGH;
                $createdAt = $now->modify(sprintf('-%d days', 3 + $idx));
            } elseif ($idx >= 24) {
                $status = $idx % 2 === 0 ? TicketStatus::CREATED : TicketStatus::WAITING_REPLY;
                $createdAt = $now->modify(sprintf('-%d hours', 2 + $idx - 24));
            }

            $ticket = (new Ticket())
                ->setSubject($subject)
                ->setDescription(sprintf(
                    "Descrição detalhada para o chamado \"%s\".\n\nImpacto reportado pelo solicitante com necessidade de verificação técnica e retorno via chat.",
                    $subject
                ))
                ->setCategory($categories[$idx % count($categories)])
                ->setPriority($priority)
                ->setCreator($idx % 3 === 0 ? $user : ($idx % 3 === 1 ? $admin : $agent))
                ->setAssignee($idx % 5 === 0 ? null : ($idx % 2 === 0 ? $agent : $admin))
                ->setCreatedAt($createdAt)
                ->setUpdatedAt($createdAt->modify('+1 hour'))
                ->setStatus($status);

            if ($status === TicketStatus::RESOLVED) {
                $resolutionHours = 2 + ($idx * 5) % 40;
                $resolvedAt = $createdAt->modify(sprintf('+%d hours', $resolutionHours));
                if ($resolvedAt > $now) {
                    $resolvedAt = $now->modify('-1 hour');
                }
                $ticket->setResolvedAt($resolvedAt);
                $ticket->setUpdatedAt($resolvedAt);
            }

            if ($idx % 4 === 0 && $ticket->getCreator() !== $admin) {
                $ticket->addCoparticipant($admin);
            }

            $manager->persist($ticket);

            $msg1 = (new Message())
                ->setTicket($ticket)
                ->setAuthor($ticket->getCreator())
                ->setBody('Chamado aberto. Aguardo orientação da equipe responsável.')
                ->setCreatedAt($createdAt->modify('+5 minutes'));
            $manager->persist($msg1);

            if ($ticket->getAssignee() !== null && $status !== TicketStatus::CREATED) {
                $msg2 = (new Message())
                    ->setTicket($ticket)
                    ->setAuthor($ticket->getAssignee())
                    ->setBody('Recebemos sua solicitação e já iniciamos a análise técnica.')
                    ->setCreatedAt($createdAt->modify('+35 minutes'));
                $manager->persist($msg2);

                if ($idx % 3 === 0) {
                    $internalNote = (new Message())
                        ->setTicket($ticket)
                        ->setAuthor($ticket->getAssignee())
                        ->setBody('Nota interna: validado nos logs do servidor; acompanhando retorno.')
                        ->setIsInternal(true)
                        ->setCreatedAt($createdAt->modify('+50 minutes'));
                    $manager->persist($internalNote);
                }
            }

            $audit = (new AuditLog())
                ->setActor($ticket->getCreator())
                ->setAction('ticket.created')
                ->setEntityType('ticket')
                ->setEntityId(null)
                ->setData(['subject' => $subject, 'priority' => $priority->value])
                ->setIp('127.0.0.1');
            $manager->persist($audit);
        }

        // Sample notifications
        $notif1 = (new Notification())
            ->setUser($admin)
            ->setMessage('Existem chamados com SLA vencido aguardando atenção.')
            ->setLink('/tickets?overdue=1');
        $notif2 = (new Notification())
            ->setUser($agent)
            ->setMessage('Novo chamado atribuído a você na fila de Suporte.')
            ->setLink('/tickets?scope=assigned');
        $notif3 = (new Notification())
            ->setUser($user)
            ->setMessage('Bem-vindo ao novo Helpdesk System 2.0!')
            ->setLink('/');

        $manager->persist($notif1);
        $manager->persist($notif2);
        $manager->persist($notif3);

        $manager->flush();
    }

    private function createUser(string $name, string $email, UserRole $role, Department $department): User
    {
        $u = (new User())
            ->setName($name)
            ->setEmail($email)
            ->setRole($role)
            ->setDepartment($department)
            ->setIsActive(true);
        $u->setPassword($this->passwordHasher->hashPassword($u, self::DEFAULT_PASSWORD));

        return $u;
    }
}
