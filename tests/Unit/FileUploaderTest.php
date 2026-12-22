<?php

namespace App\Tests\Unit;

use App\Service\FileUploader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileUploaderTest extends TestCase
{
    private string $tempDir;
    private FileUploader $uploader;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/hd_upload_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0750, true);
        $this->uploader = new FileUploader($this->tempDir);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterator as $item) {
                $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }
            rmdir($this->tempDir);
        }
    }

    public function testRejectsPhpFile(): void
    {
        $tmpFile = $this->tempDir . '/evil.php';
        file_put_contents($tmpFile, '<?php echo "pwned";');
        $uploaded = new UploadedFile($tmpFile, 'shell.php', 'application/x-php', null, true);

        $this->expectException(\InvalidArgumentException::class);
        $this->uploader->uploadAttachment($uploaded);
    }

    public function testRejectsDisguisedPhpExtensionWithTextMime(): void
    {
        $tmpFile = $this->tempDir . '/note.txt';
        file_put_contents($tmpFile, 'harmless text');
        $uploaded = new UploadedFile($tmpFile, 'exploit.php', 'text/plain', null, true);

        $this->expectException(\InvalidArgumentException::class);
        $this->uploader->uploadAttachment($uploaded);
    }

    public function testGeneratesRandomHexNameForValidTextFile(): void
    {
        $tmpFile = $this->tempDir . '/sample.txt';
        file_put_contents($tmpFile, 'Conteúdo válido de teste.');
        $uploaded = new UploadedFile($tmpFile, 'relatorio.txt', 'text/plain', null, true);

        $attachment = $this->uploader->uploadAttachment($uploaded);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.txt$/', $attachment->getStoredName());
        $this->assertSame('relatorio.txt', $attachment->getOriginalName());
        $this->assertFileExists($this->uploader->getAttachmentPath($attachment->getStoredName()));
    }
}
