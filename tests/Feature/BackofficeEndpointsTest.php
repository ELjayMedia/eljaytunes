<?php

namespace Tests\Feature;

use App\Services\Backoffice\BackofficeTotals;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * TUNES-41: runs the back office queries against the invoice columns
 * production has, where BeMusic's old "paid" column no longer exists.
 */
class BackofficeEndpointsTest extends TestCase
{
    private const SECRET = 'kkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkk';

    protected function setUp(): void
    {
        parent::setUp();
        config(['eljaytunes.backoffice.secret' => self::SECRET]);

        Schema::create('invoices', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('subscription_id');
            $table->integer('amount_paid')->nullable();
            $table->string('status', 40)->default('paid');
            $table->string('currency', 40)->nullable();
            $table->timestamps();
        });
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->integer('price_id')->nullable();
            $table->string('gateway_name')->nullable();
        });
        Schema::create('prices', function (Blueprint $table) {
            $table->increments('id');
            $table->decimal('amount', 13, 2);
            $table->string('currency');
            $table->string('interval');
            $table->integer('interval_count');
        });
    }

    private function signedGet(string $endpoint, string $query)
    {
        $stamp = (string) time();

        return $this->getJson("api/v1/eljay/backoffice/$endpoint?$query", [
            BackofficeTotals::PLATFORM_HEADER => BackofficeTotals::PLATFORM,
            BackofficeTotals::TIMESTAMP_HEADER => $stamp,
            BackofficeTotals::SIGNATURE_HEADER => 'sha256=' . BackofficeTotals::sign(self::SECRET, $stamp, $query),
        ]);
    }

    public function test_daily_totals_count_only_paid_invoices_of_that_day(): void
    {
        DB::table('prices')->insert(['id' => 1, 'amount' => 50, 'currency' => 'SZL', 'interval' => 'month', 'interval_count' => 1]);
        DB::table('subscriptions')->insert(['id' => 1, 'user_id' => 1, 'price_id' => 1, 'gateway_name' => 'paystack']);
        foreach ([
            [4000, 'paid', '2026-12-23 22:00:00'],
            [null, 'paid', '2026-12-24 21:59:59'],
            [9900, 'draft', '2026-12-24 10:00:00'],
            [9900, 'paid', '2026-12-24 22:00:00'],
        ] as [$amount, $status, $at]) {
            DB::table('invoices')->insert([
                'subscription_id' => 1, 'amount_paid' => $amount, 'status' => $status,
                'currency' => 'SZL', 'created_at' => $at,
            ]);
        }

        $rails = $this->signedGet('daily-totals', 'date=2026-12-24')->assertOk()->json('rails');
        $this->assertCount(1, $rails);
        $this->assertSame('paystack', $rails[0]['rail']);
        $this->assertSame(2, $rails[0]['count']);
        $this->assertEquals(90, $rails[0]['gross']);
    }

    public function test_quiet_day_and_month_answer_with_nothing_to_report(): void
    {
        $this->signedGet('daily-totals', 'date=2026-12-24')->assertOk()->assertJsonPath('rails', []);
        $this->signedGet('royalty-statement', 'month=2026-11')->assertOk()->assertJsonPath('artists', []);
    }
}
