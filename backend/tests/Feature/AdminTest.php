<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\Role;
use App\Filament\Pages\KitchenRecap;
use App\Filament\Pages\OperationalSettings;
use App\Filament\Pages\Reports;
use App\Filament\Resources\Deliveries\Pages\ManageDeliveries;
use App\Filament\Resources\Menus\Pages\ManageMenus;
use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Menu;
use App\Models\User;
use App\Services\ReportService;
use App\Services\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(self::MONDAY);
        $this->admin = $this->user(Role::Admin);
    }

    public function test_every_admin_page_renders_with_data(): void
    {
        $menu = $this->menu();
        $this->schedule($menu);
        $this->order($this->user(), $menu, 2, paid: true);
        $this->subscribe($this->user());
        $this->actingAs($this->admin, 'web');

        $urls = collect(Filament::getPanel('admin')->getResources())->map(fn ($r) => $r::getUrl())
            ->merge(collect(Filament::getPanel('admin')->getPages())->map(fn ($p) => $p::getUrl()));
        $this->assertGreaterThan(15, $urls->count());

        foreach ($urls as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
    }

    public function test_bulk_assign_and_process(): void
    {
        $menu = $this->menu();
        $this->schedule($menu);
        $a = $this->order($this->user(), $menu, 1, paid: true)->deliveries()->first();
        $b = $this->order($this->user(), $menu, 1, paid: true)->deliveries()->first();
        $courier = $this->user(Role::Courier);
        $this->actingAs($this->admin, 'web');

        Livewire::test(ManageDeliveries::class)->selectTableRecords([$a->id, $b->id])
            ->callAction(\Filament\Actions\Testing\TestAction::make('assign')->table()->bulk(), ['courier_id' => $courier->id])
            ->assertHasNoFormErrors();
        $this->assertSame([$courier->id, $courier->id], [$a->fresh()->courier_id, $b->fresh()->courier_id]);

        Livewire::test(ManageDeliveries::class)->selectTableRecords([$a->id])
            ->callAction(\Filament\Actions\Testing\TestAction::make('process')->table()->bulk());
        $this->assertSame(DeliveryStatus::Processing, $a->fresh()->status);
    }

    public function test_admin_creates_menu_and_courier(): void
    {
        $category = $this->menu()->category_id;
        $this->actingAs($this->admin, 'web');

        Livewire::test(ManageMenus::class)->callAction('create', [
            'name' => 'Sup Baru', 'category_id' => $category, 'price' => 25000, 'description' => 'Segar', 'ingredients' => ['wortel'], 'is_active' => true,
        ])->assertHasNoFormErrors();
        $this->assertSame('sup-baru', Menu::firstWhere('name', 'Sup Baru')->slug);

        Livewire::test(ManageUsers::class)->callAction('create', [
            'name' => 'Kurir Baru', 'email' => 'kurir2@example.com', 'phone' => '081234567891', 'role' => 'kurir', 'password' => 'rahasia123',
        ])->assertHasNoFormErrors();
        $courier = User::firstWhere('email', 'kurir2@example.com');
        $this->assertSame(Role::Courier, $courier->role);
        $this->postJson('/api/v1/login', ['email' => $courier->email, 'password' => 'rahasia123'])->assertOk();
    }

    public function test_settings_are_saved_and_used(): void
    {
        $this->actingAs($this->admin, 'web');

        Livewire::test(OperationalSettings::class)->set('data.cutoff_time', '18:00')->call('save')->assertHasNoErrors();

        $this->assertSame('18:00', app(Settings::class)->get('cutoff_time'));
        $this->assertSame(['siang', 'sore'], array_column(app(Settings::class)->get('slots'), 'key'));
    }

    public function test_reports_and_exports(): void
    {
        $menu = $this->menu(['name' => 'Laris', 'price' => 30000]);
        $this->schedule($menu);
        $order = $this->order($this->user(), $menu, 2, paid: true);
        $this->order($this->user(), $menu, 5);
        $report = app(ReportService::class);

        $this->assertSame(70000, $report->sales(now(), now())['total']);
        $this->assertEquals(2, $report->kitchen(self::TUESDAY)->sum('qty'));

        $this->actingAs($this->admin, 'web');
        Livewire::test(KitchenRecap::class)->assertSee('Laris')->callAction('export')->assertFileDownloaded('rekap-dapur-2027-01-05.xlsx');
        Livewire::test(Reports::class)->assertSee('Rp70.000')->callAction('export')->assertFileDownloaded();

        Livewire::test(ManageOrders::class)->callAction(\Filament\Actions\Testing\TestAction::make('cancel')->table($order), ['reason' => 'Uji']);
        $this->assertSame(0, $report->sales(now(), now())['total']);
    }
}
