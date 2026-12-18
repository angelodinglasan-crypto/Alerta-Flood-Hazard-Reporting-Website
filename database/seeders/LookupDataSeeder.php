<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LookupDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $timestamp = now();

        DB::table('roles')->upsert([
            ['id' => 1, 'code' => 'citizen', 'name' => 'Citizen', 'description' => 'Regular resident', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 2, 'code' => 'responder', 'name' => 'Responder', 'description' => 'Emergency response personnel', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 3, 'code' => 'admin', 'name' => 'Admin', 'description' => 'System administrator', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 4, 'code' => 'superadmin', 'name' => 'Superadmin', 'description' => 'System administrator', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 5, 'code' => 'team_leader', 'name' => 'Team Leader', 'description' => 'Responder Team Leader / Commander', 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ], ['id'], ['code', 'name', 'description', 'updated_at']);

        DB::table('hazard_types')->upsert([
            ['id' => 1, 'code' => 'flood', 'name_en' => 'Flooding', 'name_fil' => 'Baha', 'icon' => null, 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 2, 'code' => 'river_overflow', 'name_en' => 'River Overflow', 'name_fil' => 'Pag-apaw ng Ilog', 'icon' => 'waves', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 3, 'code' => 'landslide', 'name_en' => 'Landslide', 'name_fil' => 'Pagguho ng Lupa', 'icon' => 'landscape', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 4, 'code' => 'fallen_tree', 'name_en' => 'Fallen Tree', 'name_fil' => 'Nabuwal na Puno', 'icon' => 'tree', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 6, 'code' => 'other', 'name_en' => 'Other', 'name_fil' => 'Iba pa', 'icon' => 'help-circle', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ], ['id'], ['code', 'name_en', 'name_fil', 'icon', 'is_active', 'updated_at']);

        DB::table('severity_levels')->upsert([
            ['id' => 1, 'severity_rank' => 1, 'name_en' => 'Low', 'name_fil' => 'Mababa', 'map_color' => '#00FF00', 'heatmap_weight' => '1.00', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 2, 'severity_rank' => 2, 'name_en' => 'Moderate', 'name_fil' => 'Katamtaman', 'map_color' => '#F59E0B', 'heatmap_weight' => '1.50', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 3, 'severity_rank' => 3, 'name_en' => 'High', 'name_fil' => 'Mataas', 'map_color' => '#EF4444', 'heatmap_weight' => '2.00', 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 4, 'severity_rank' => 4, 'name_en' => 'Critical', 'name_fil' => 'Kritikal', 'map_color' => '#7F1D1D', 'heatmap_weight' => '3.00', 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ], ['id'], ['severity_rank', 'name_en', 'name_fil', 'map_color', 'heatmap_weight', 'updated_at']);

        DB::table('report_statuses')->upsert([
            ['id' => 1, 'code' => 'reported', 'name_en' => 'Reported', 'name_fil' => 'Naiulat', 'sort_order' => 1, 'is_terminal' => false, 'is_public' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 2, 'code' => 'verified', 'name_en' => 'Verified', 'name_fil' => 'Beripikado', 'sort_order' => 2, 'is_terminal' => false, 'is_public' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 3, 'code' => 'responding', 'name_en' => 'Responding', 'name_fil' => 'Tumutugon', 'sort_order' => 3, 'is_terminal' => true, 'is_public' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 4, 'code' => 'resolved', 'name_en' => 'Resolved', 'name_fil' => 'Nalutas', 'sort_order' => 4, 'is_terminal' => true, 'is_public' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ], ['id'], ['code', 'name_en', 'name_fil', 'sort_order', 'is_terminal', 'is_public', 'updated_at']);

        DB::table('puroks')->upsert([
            ['id' => 1, 'name' => 'Purok 1', 'description' => null, 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 2, 'name' => 'Purok 2', 'description' => 'Riverside area', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 3, 'name' => 'Purok 3', 'description' => 'Highway side', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 4, 'name' => 'Purok 4', 'description' => 'School zone', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['id' => 5, 'name' => 'Purok 5', 'description' => 'Coastal area', 'is_active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ], ['id'], ['name', 'description', 'is_active', 'updated_at']);
    }
}
