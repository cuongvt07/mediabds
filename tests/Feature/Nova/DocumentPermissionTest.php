<?php

namespace Tests\Feature\Nova;

use App\Services\NovaAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class DocumentPermissionTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    private NovaAccessService $access;

    protected function setUp(): void
    {
        parent::setUp();
        config(['nova_demo.enabled' => false]);
        Storage::fake('local');
        $this->access = app(NovaAccessService::class);
        $this->verifiedSession();
    }

    private function listingWithPdf(): array
    {
        $source = $this->staff('ctv');
        Storage::disk('local')->put('nova/intakes/test/so-do.pdf', '%PDF-1.4 test');
        $listing = $this->inventoryListing($source, 2, 'Tỷ', ['nova/intakes/test/so-do.pdf']);

        return [$source, $listing];
    }

    private function open($user, $listing)
    {
        return $this->actingAs($user)->withSession($this->verifiedSessionData())->get(route('nova.document', ['listing' => $listing->id, 'index' => 0]));
    }

    public function test_a_contact_grant_does_not_open_the_original_papers(): void
    {
        [, $listing] = $this->listingWithPdf();
        $seller = $this->staff('ctv');
        $admin = $this->staff('admin');
        $request = $this->access->request($seller, $listing->id, 60, 'introduce_customer', 'Khách cần xem thông tin chủ nhà');
        $this->access->approve($admin, $request->id, 'ok');

        $this->assertSame('0912345678', $this->access->revealContact($seller, $listing->id)['phone']);
        $this->open($seller, $listing)->assertForbidden();
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'access.document_denied', 'actor_user_id' => $seller->id]);
    }

    public function test_a_document_grant_opens_the_papers_until_it_expires_and_is_separate_from_contact(): void
    {
        [, $listing] = $this->listingWithPdf();
        $seller = $this->staff('ctv');
        $admin = $this->staff('admin');
        $request = $this->access->request($seller, $listing->id, 120, 'verify_information', 'Cần đối chiếu sổ đỏ với khách', 'document.view');
        $this->assertSame('document.view', $request->permission);
        $this->access->approve($admin, $request->id, 'ok');

        $this->open($seller, $listing)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'access.document_viewed', 'actor_user_id' => $seller->id]);
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $this->access->revealContact($seller, $listing->id); // the paper grant must not reveal the phone
    }

    public function test_document_requests_are_limited_to_one_or_two_hours_and_deduplicated_per_permission(): void
    {
        [, $listing] = $this->listingWithPdf();
        $seller = $this->staff('ctv');

        try { $this->access->request($seller, $listing->id, 1440, 'verify_information', 'Muốn xem trọn một ngày', 'document.view'); $this->fail('24h accepted'); } catch (ValidationException) { $this->assertTrue(true); }

        // a pending contact request does not block a document request, but a second document request is refused
        $this->access->request($seller, $listing->id, 60, 'verify_information', 'Xin xem thông tin chủ nhà');
        $this->access->request($seller, $listing->id, 60, 'verify_information', 'Xin xem giấy tờ gốc của căn này', 'document.view');
        $this->expectException(ValidationException::class);
        $this->access->request($seller, $listing->id, 60, 'verify_information', 'Xin xem giấy tờ gốc lần hai nữa', 'document.view');
    }

    public function test_the_source_and_admin_still_open_the_papers_directly_and_strangers_cannot(): void
    {
        [$source, $listing] = $this->listingWithPdf();

        $this->open($source, $listing)->assertOk();
        $this->open($this->staff('admin'), $listing)->assertOk();
        $this->open($this->staff('expert'), $listing)->assertForbidden();
    }
}
