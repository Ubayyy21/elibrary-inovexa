<?php

namespace Tests\Feature;

use App\Support\Library;
use Tests\TestCase;

class DigitalCollectionTest extends TestCase
{
    public function test_digital_collection_metadata_is_recorded(): void
    {
        $library = new Library;
        $library->addDigitalCollection([
            'title' => 'Arsip Digital Nusantara',
            'author' => 'Tim Perpustakaan',
            'category' => 'Sejarah',
            'format' => 'PDF',
            'license' => 'Akses Terbuka',
            'filename' => 'arsip.pdf',
            'path' => 'digital-collections/arsip.pdf',
            'size' => '1,2 MB',
            'status' => 'AKTIF',
        ]);

        $this->assertCount(1, $library->digitalCollections);
        $this->assertSame('Arsip Digital Nusantara', $library->digitalCollections[0]['title']);
        $this->assertSame('PDF', $library->digitalCollections[0]['format']);
    }

    public function test_broadcast_is_stored_with_recipient_and_channel(): void
    {
        $library = new Library;
        $library->recordBroadcast([
            'title' => 'Koleksi Baru',
            'message' => 'Koleksi e-book terbaru telah tersedia.',
            'channel' => 'Semua Kanal',
            'recipient' => 'Anggota Aktif',
            'sent_by' => 'Budi Santoso',
        ]);

        $this->assertCount(1, $library->broadcasts);
        $this->assertSame('Anggota Aktif', $library->broadcasts[0]['recipient']);
        $this->assertSame('Semua Kanal', $library->broadcasts[0]['channel']);
    }
}
