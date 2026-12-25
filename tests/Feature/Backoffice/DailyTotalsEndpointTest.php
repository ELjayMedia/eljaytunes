<?php

namespace Tests\Feature\Backoffice;

use App\Services\Backoffice\BackofficeTotals;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * TUNES-41: the nightly totals query must run against the invoices table as
 * BeMusic leaves it after its 2025_12_28 migration (status, no `paid` column).
 */
class DailyTotalsEndpointTest extends TestCase
{
    private const SECRET = 'test-secret-that-is-at-least-32-characters-long';

    protected function setUp(): void
    {
        parent::setUp();
        config(['eljaytunes.backoffice.secret' => self::SECRET]);

        foreach (['invoices', 'subscriptions', 'prices'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('prices', function (Blueprint $t) {
            $t->id();
            $t->decimal('amount', 13, 2)->nullable();
            $t->string('currency', 10)->nullable();
        });
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('price_id')->nullable();
            $t->string('gateway_name')->nullable();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('subscription_id')->nullable();
            $t->integer('amount_paid')->nullable();
            $t->string('status', 40)->default('paid');
            $t->string('currency', 40)->nullable();
            $t->timestamps();
        });
    }

    private function getSigned(string $date)
    {
        $ts = (string) time();

        return $this->getJson('/api/v1/eljay/backoffice/daily-totals?date=' . $date, [
            BackofficeTotals::PLATFORM_HEADER => BackofficeTotals::PLATFORM,
            BackofficeTotals::TIMESTAMP_HEADER => $ts,
            BackofficeTotals::SIGNATURE_HEADER => 'sha256=' . BackofficeTotals::sign(self::SECRET, $ts, 'date=' . $date),
        ]);
    }

    public function test_sums_paid_invoices_without_the_removed_paid_column(): void
    {
        $this->assertFalse(Schema::hasColumn('invoices', 'paid'));
        DB::table('prices')->insert(['id' => 1, 'amount' => 49.99, 'currency' => 'SZL']);
        DB::table('subscriptions')->insert(['id' => 1, 'price_id' => 1, 'gateway_name' => 'paystack']);
        // 10:00 on 24 Dec in Eswatini is 08:00 UTC.
        $at = '2026-12-24 08:00:00';
        DB::table('invoices')->insert([
            ['subscription_id' => 1, 'amount_paid' => 4999, 'status' => 'paid', 'currency' => 'SZL', 'created_at' => $at, 'updated_at' => $at],
            ['subscription_id' => 1, 'amount_paid' => null, 'status' => 'paid', 'currency' => null, 'created_at' => $at, 'updated_at' => $at],
            ['subscription_id' => 1, 'amount_paid' => 4999, 'status' => 'draft', 'currency' => 'SZL', 'created_at' => $at, 'updated_at' => $at],
        ]);

        $this->getSigned('2026-12-24')
            ->assertOk()
            ->assertJsonPath('rails.0.rail', 'paystack')
            ->assertJsonPath('rails.0.count', 2)
            ->assertJsonPath('rails.0.gross', 99.98);
    }

    public function test_a_day_with_no_sales_answers_with_no_rails(): void
    {
        $this->getSigned('2026-12-24')->assertOk()->assertJsonPath('rails', []);
    }
}
