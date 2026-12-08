<?php

namespace Tests\Unit;

use App\Jobs\SendOrderXmlToDecora;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SendOrderXmlToDecoraJobTest extends TestCase
{
    public function test_job_uploads_xml_to_sftp_decora_disk(): void
    {
        Storage::fake('public');
        Storage::fake('sftp_decora');

        $localPath = 'order_xml/2026/12/EDI-EASY02-42.xml';
        $remoteFile = 'EDI-EASY02-42.xml';
        $xml = "<?xml version='1.0' encoding='utf-8'?>\n<Transfer><Test>42</Test></Transfer>";

        Storage::disk('public')->put($localPath, $xml);

        $job = new SendOrderXmlToDecora(42, $localPath, $remoteFile);
        $job->handle();

        Storage::disk('sftp_decora')->assertExists($remoteFile);
        $this->assertSame($xml, Storage::disk('sftp_decora')->get($remoteFile));
    }

    public function test_job_throws_when_local_xml_is_missing(): void
    {
        Storage::fake('public');
        Storage::fake('sftp_decora');

        $job = new SendOrderXmlToDecora(99, 'order_xml/2026/12/EDI-EASY02-99.xml', 'EDI-EASY02-99.xml');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Local XML file not found');

        $job->handle();
    }

    public function test_job_throws_when_sftp_upload_fails_so_queue_retries(): void
    {
        Storage::fake('public');

        $localPath = 'order_xml/2026/12/EDI-EASY02-77.xml';
        $remoteFile = 'EDI-EASY02-77.xml';
        Storage::disk('public')->put($localPath, '<Transfer />');

        $failingDisk = $this->createMock(Filesystem::class);
        $failingDisk->expects($this->once())
            ->method('put')
            ->with($remoteFile, '<Transfer />')
            ->willThrowException(new RuntimeException('SFTP connection timed out'));

        Storage::set('sftp_decora', $failingDisk);

        $job = new SendOrderXmlToDecora(77, $localPath, $remoteFile);

        $this->assertSame(5, $job->tries);
        $this->assertSame([10, 60, 300, 900], $job->backoff);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SFTP connection timed out');

        $job->handle();
    }

    public function test_filesystems_config_uses_sftp_decora_without_ftp_keys(): void
    {
        $disks = config('filesystems.disks');

        $this->assertArrayNotHasKey('ftp_decora', $disks);
        $this->assertArrayHasKey('sftp_decora', $disks);
        $this->assertArrayHasKey('sftp_decora_acknowledgements', $disks);

        $sftp = $disks['sftp_decora'];

        $this->assertSame('sftp', $sftp['driver']);
        $this->assertSame('/EDIFiles', $sftp['root']);
        $this->assertSame(30, $sftp['timeout']);
        $this->assertTrue($sftp['throw']);
        $this->assertArrayHasKey('privateKey', $sftp);
        $this->assertArrayHasKey('passphrase', $sftp);
        $this->assertArrayHasKey('hostFingerprint', $sftp);
        $this->assertArrayNotHasKey('passive', $sftp);
        $this->assertArrayNotHasKey('ssl', $sftp);

        $ackSftp = $disks['sftp_decora_acknowledgements'];
        $this->assertSame('sftp', $ackSftp['driver']);
        $this->assertSame('/orderAcknowledgements', $ackSftp['root']);
        $this->assertSame(30, $ackSftp['timeout']);
        $this->assertTrue($ackSftp['throw']);
    }

    public function test_sftp_decora_driver_instantiates_flysystem_sftp_v3_adapter(): void
    {
        config([
            'filesystems.disks.sftp_decora.host' => 'sftp.example.com',
            'filesystems.disks.sftp_decora.username' => 'EASY02',
            'filesystems.disks.sftp_decora.password' => 'secret',
            'filesystems.disks.sftp_decora_acknowledgements.host' => 'sftp.example.com',
            'filesystems.disks.sftp_decora_acknowledgements.username' => 'EASY02',
            'filesystems.disks.sftp_decora_acknowledgements.password' => 'secret',
        ]);

        $disk = Storage::disk('sftp_decora');
        $this->assertInstanceOf(\Illuminate\Filesystem\FilesystemAdapter::class, $disk);
        $this->assertInstanceOf(\League\Flysystem\PhpseclibV3\SftpAdapter::class, $disk->getAdapter());

        $ackDisk = Storage::disk('sftp_decora_acknowledgements');
        $this->assertInstanceOf(\Illuminate\Filesystem\FilesystemAdapter::class, $ackDisk);
        $this->assertInstanceOf(\League\Flysystem\PhpseclibV3\SftpAdapter::class, $ackDisk->getAdapter());
    }
}
