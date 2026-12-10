<?php




namespace Tests\Feature;

use App\Models\ApplicationReferralLink;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApplicationReferralLinkTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Company Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create([
            'name' => 'Master Admin',
            'email' => 'master@hrm.test',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $this->superAdmin->assignRole('Super Admin');
    }

    public function test_dynamic_per_person_application_links_track_leads_and_preserve_history(): void
    {
        $company = Company::create([
            'name' => 'BuzzBlu Hub',
            'email' => 'hub@test.com',
            'status' => 'active',
        ]);

        Position::create([
            'company_id' => $company->id,
            'title' => 'Telesales Executive',
            'is_active' => true,
        ]);

        // 1. Create dynamic links for Manager Saddam & GM Faruk
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->post(route('positions.referral-links.store'), [
                'person_name' => 'Manager Saddam',
                'role_label' => 'Manager',
            ])->assertRedirect();

        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->post(route('positions.referral-links.store'), [
                'person_name' => 'GM Faruk',
                'role_label' => 'GM',
            ])->assertRedirect();

        $saddamLink = ApplicationReferralLink::where('company_id', $company->id)
            ->where('person_name', 'Manager Saddam')
            ->firstOrFail();
        $farukLink = ApplicationReferralLink::where('company_id', $company->id)
            ->where('person_name', 'GM Faruk')
            ->firstOrFail();

        $this->assertSame('manager-saddam', $saddamLink->slug);
        $this->assertSame('gm-faruk', $farukLink->slug);

        // 2. Candidate A visits Manager Saddam's dynamic URL and registers
        $this->get('/apply/buzzblu-hub/manager-saddam')->assertOk();

        $this->post('/apply/buzzblu-hub/manager-saddam', [
            'name' => 'Lead One',
            'email' => 'lead1@example.com',
            'phone' => '01700000001',
            'position' => 'Telesales Executive',
            'ref' => 'manager-saddam',
        ])->assertRedirect(route('candidate.iq'));

        $lead1 = Candidate::where('email', 'lead1@example.com')->firstOrFail();
        $this->assertSame($saddamLink->id, $lead1->referral_link_id);
        $this->assertSame('Manager Saddam', $lead1->referred_by_name);
        $this->assertSame('manager-saddam', $lead1->referred_by_slug);

        // Clear funnel session for next candidate
        session()->flush();

        // 3. Candidate B visits GM Faruk's link via ?ref query param and registers
        $this->get('/apply/buzzblu-hub?ref=gm-faruk')->assertOk();

        $this->post('/apply/buzzblu-hub', [
            'name' => 'Lead Two',
            'email' => 'lead2@example.com',
            'phone' => '01700000002',
            'position' => 'Telesales Executive',
        ])->assertRedirect(route('candidate.iq'));

        $lead2 = Candidate::where('email', 'lead2@example.com')->firstOrFail();
        $this->assertSame($farukLink->id, $lead2->referral_link_id);
        $this->assertSame('GM Faruk', $lead2->referred_by_name);
        $this->assertSame('gm-faruk', $lead2->referred_by_slug);

        session()->flush();

        // 4. Candidate C uses direct company link (no ref)
        $this->get('/apply/buzzblu-hub')->assertOk();

        $this->post('/apply/buzzblu-hub', [
            'name' => 'Direct Lead',
            'email' => 'direct@example.com',
            'phone' => '01700000003',
            'position' => 'Telesales Executive',
        ])->assertRedirect(route('candidate.iq'));

        $directLead = Candidate::where('email', 'direct@example.com')->firstOrFail();
        $this->assertNull($directLead->referral_link_id);
        $this->assertNull($directLead->referred_by_name);

        // 5. /applications loads all 3 leads + referralLinks + initialSource
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->get(route('applications.index'))
            ->assertOk();

        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->get(route('applications.index', ['source' => 'manager-saddam']))
            ->assertOk();

        // 6. Deleting a referral link keeps historical candidate referred_by_name intact
        $this->actingAs($this->superAdmin)
            ->withSession(['active_company_id' => $company->id])
            ->delete(route('positions.referral-links.destroy', $saddamLink->id))
            ->assertRedirect();

        $lead1->refresh();
        $this->assertNull($lead1->referral_link_id);
        $this->assertSame('Manager Saddam', $lead1->referred_by_name);
        $this->assertSame('manager-saddam', $lead1->referred_by_slug);
    }
}
