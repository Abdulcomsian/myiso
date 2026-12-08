<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When each certificate's next audit falls due.
     *
     * An ISO certificate runs three years and carries a surveillance audit
     * every year in between. This database held only the expiry date, so the
     * dashboard could only count down to the end of the three years - which
     * is why a client was being shown "669 d left" for a date a year and a
     * half past anything they could act on.
     *
     * The admin sets this date on Edit User, one per standard, and updates it
     * each year. It is deliberately NOT worked out and written back by any
     * job: a date that rolls itself forward can never read as overdue, and
     * "this audit is overdue" is the one thing on that card worth seeing.
     *
     * Null is the normal state, not a gap to be filled. Where this is empty
     * the dashboard falls back to the next anniversary of the expiry date,
     * which is the same day of the year the audit actually falls on - so 827
     * of the 840 clients here get a correct annual countdown on day one,
     * without anybody typing anything. The column exists so that an audit
     * booked a few weeks either side of that anniversary can be recorded as
     * the real date, and it takes precedence wherever it is filled in.
     *
     * date, null, alongside the matching *_expirydate column it belongs to.
     * Nothing is backfilled and no existing row changes.
     *
     * Guarded column by column: these two databases have drifted over the
     * years, and a column that is already present on one site must not stop
     * the other two being added.
     */
    private $columns = [
        'iso9001_renewaldate'  => 'iso9001_expirydate',
        'iso14001_renewaldate' => 'iso14001_expirydate',
        'iso45001_renewaldate' => 'iso45001_expirydate',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('users')) return;

        foreach ($this->columns as $new => $after) {
            if (Schema::hasColumn('users', $new)) continue;

            Schema::table('users', function (Blueprint $table) use ($new, $after) {
                $col = $table->date($new)->nullable();
                // placed beside the expiry it belongs to, so the two read
                // together in any tool that lists the columns in order
                if (Schema::hasColumn('users', $after)) $col->after($after);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) return;

        foreach (array_keys($this->columns) as $col) {
            if (!Schema::hasColumn('users', $col)) continue;
            Schema::table('users', function (Blueprint $table) use ($col) {
                $table->dropColumn($col);
            });
        }
    }
};
