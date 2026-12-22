<?php

namespace App\Service;

use App\Entity\Attachment;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileUploader
{
    public const MAX_ATTACHMENT_SIZE = 10 * 1024 * 1024; // 10 MB
    public const MAX_AVATAR_SIZE = 2 * 1024 * 1024; // 2 MB

    /**
     * @var list<string>
     */
    public const ALLOWED_ATTACHMENT_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'text/plain',
        'text/csv',
        'application/csv',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/x-zip-compressed',
        'audio/mpeg',
        'audio/mp3',
    ];

    /**
     * @var list<string>
     */
    public const ALLOWED_AVATAR_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    /**
     * @var list<string>
     */
    private const BLOCKED_EXTENSIONS = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar',
        'sh', 'bash', 'exe', 'bat', 'cmd', 'com', 'js', 'mjs', 'cjs', 'html', 'htm', 'svg',
    ];

    /**
     * @var list<string>
     */
    private const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'pdf', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'mp3',
    ];

    public function __construct(
        #[Autowire('%app.uploads_dir%')]
        private readonly string $uploadsDir,
    ) {
    }

    public function uploadAttachment(UploadedFile $file): Attachment
    {
        $this->validateFile($file, self::ALLOWED_ATTACHMENT_MIMES, self::MAX_ATTACHMENT_SIZE);

        $mimeType = $file->getMimeType() ?? 'application/octet-stream';
        $extension = strtolower($file->guessExtension() ?? '');
        if ($extension === '' || !in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException('Extensão de arquivo não permitida.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $size = $file->getSize() ?: 0;
        $originalName = $this->sanitizeOriginalName($file->getClientOriginalName());

        $this->moveFile($file, 'attachments', $storedName);

        return (new Attachment())
            ->setStoredName($storedName)
            ->setOriginalName($originalName)
            ->setMimeType($mimeType)
            ->setSize($size);
    }

    public function uploadAvatar(UploadedFile $file): string
    {
        $this->validateFile($file, self::ALLOWED_AVATAR_MIMES, self::MAX_AVATAR_SIZE);

        $extension = strtolower($file->guessExtension() ?? '');
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            throw new \InvalidArgumentException('A foto de perfil deve ser uma imagem válida (JPG, PNG, GIF ou WebP).');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $this->moveFile($file, 'avatars', $storedName);

        return $storedName;
    }

    public function getAttachmentPath(string $storedName): string
    {
        $safe = basename($storedName);

        return $this->uploadsDir . '/attachments/' . $safe;
    }

    public function getAvatarPath(string $storedName): string
    {
        $safe = basename($storedName);

        return $this->uploadsDir . '/avatars/' . $safe;
    }

    public function removeAvatar(?string $storedName): void
    {
        if ($storedName === null || $storedName === '') {
            return;
        }
        $path = $this->getAvatarPath($storedName);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function removeAttachmentFile(string $storedName): void
    {
        $path = $this->getAttachmentPath($storedName);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @param list<string> $allowedMimes
     */
    private function validateFile(UploadedFile $file, array $allowedMimes, int $maxSize): void
    {
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Falha no upload do arquivo.');
        }

        $clientExt = strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
        if (in_array($clientExt, self::BLOCKED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException('Tipo de arquivo bloqueado por segurança.');
        }

        $size = $file->getSize();
        if ($size === false || $size <= 0 || $size > $maxSize) {
            throw new \InvalidArgumentException(sprintf(
                'O arquivo excede o tamanho máximo permitido (%d MB).',
                (int) round($maxSize / 1048576)
            ));
        }

        $mimeType = $file->getMimeType();
        if ($mimeType === null || !in_array($mimeType, $allowedMimes, true)) {
            throw new \InvalidArgumentException('Formato de arquivo não permitido.');
        }
    }

    private function moveFile(UploadedFile $file, string $subDir, string $storedName): void
    {
        $targetDir = $this->uploadsDir . '/' . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
            throw new FileException('Não foi possível criar o diretório seguro de uploads.');
        }

        $file->move($targetDir, $storedName);
    }

    private function sanitizeOriginalName(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $clean = preg_replace('/[^\p{L}\p{N}._\- ]+/u', '_', $base) ?? 'arquivo';
        $clean = trim($clean);

        return $clean !== '' ? mb_substr($clean, 0, 200) : 'arquivo';
    }
}
