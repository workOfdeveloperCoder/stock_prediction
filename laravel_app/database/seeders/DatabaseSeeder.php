<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // Seed default user
        DB::table('users')->insertOrIgnore([
            'id' => 1,
            'name' => 'PSX Trader',
            'email' => 'trader@psx.com',
            'password' => Hash::make('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed stocks
        $stocks = [
            ['symbol' => 'HBL.KA', 'name' => 'Habib Bank Limited', 'type' => 'stock'],
            ['symbol' => 'OGDC.KA', 'name' => 'Oil & Gas Development Company', 'type' => 'stock'],
            ['symbol' => 'UBL.KA', 'name' => 'United Bank Limited', 'type' => 'stock'],
            ['symbol' => 'JSGCL.KA', 'name' => 'JS Global Capital Limited', 'type' => 'stock'],
            ['symbol' => 'ENGRO.KA', 'name' => 'Engro Corporation', 'type' => 'stock'],
            ['symbol' => 'MEEZAN-IIF', 'name' => 'Meezan Islamic Income Fund', 'type' => 'mutual_fund'],
            ['symbol' => 'MEEZAN-SF', 'name' => 'Meezan Sovereign Fund', 'type' => 'mutual_fund'],
        ];

        foreach ($stocks as $stock) {
            DB::table('stocks')->insertOrIgnore([
                'symbol' => $stock['symbol'],
                'name' => $stock['name'],
                'type' => $stock['type'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Add watchlist for default user
        DB::table('watchlists')->insertOrIgnore([
            ['user_id' => 1, 'stock_id' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => 1, 'stock_id' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => 1, 'stock_id' => 5, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
