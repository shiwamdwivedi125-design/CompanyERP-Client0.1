<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\FileUploadService;
use App\Services\PaymentGatewayService;

final class SettingController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $company = Database::selectOne('SELECT * FROM companies WHERE id = ?', [$co]);
        $rawSettings = Database::select('SELECT setting_key, setting_value FROM company_settings WHERE company_id = ?', [$co]);
        $settings = [];
        foreach ($rawSettings as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        $companies = Database::select('SELECT id, name, code, city, currency_code, is_active FROM companies ORDER BY id ASC');
        Response::view('settings/index', [
            'title'     => 'Company & ERP Settings',
            'company'   => $company,
            'settings'  => $settings,
            'companies' => $companies,
            'gateway'   => PaymentGatewayService::statusInfo(),
            'dbDriver'  => Database::driver(),
        ]);
    }

    public function update(Request $r): void
    {
        $co = current_company_id();
        try {
            $update = [
                'name'              => $r->str('name'),
                'legal_name'        => $r->str('legal_name'),
                'email'             => $r->str('email'),
                'phone'             => $r->str('phone'),
                'website'           => $r->str('website'),
                'address_line1'     => $r->str('address_line1'),
                'city'              => $r->str('city'),
                'state'             => $r->str('state'),
                'state_code'        => $r->str('state_code'),
                'postal_code'       => $r->str('postal_code'),
                'gstin'             => strtoupper($r->str('gstin')),
                'pan_number'        => strtoupper($r->str('pan_number')),
                'currency_code'     => strtoupper($r->str('currency_code', 'INR')),
                'currency_symbol'   => $r->str('currency_symbol', '₹'),
                'timezone'          => $r->str('timezone', 'Asia/Kolkata'),
                'fiscal_year_start' => max(1, min(12, $r->int('fiscal_year_start', 4))),
                'updated_at'        => Database::now(),
            ];
            if ($logo = $r->file('logo')) {
                $stored = FileUploadService::store($logo, 'logos', true);
                $update['logo_path'] = $stored['stored_path'];
            }
            Database::update('companies', $update, 'id = ?', [$co]);

            foreach (['invoice_prefix', 'quotation_prefix', 'payment_prefix', 'default_terms', 'reminder_enabled', 'reminder_days', 'gst_enabled'] as $key) {
                $val = (string) $r->input($key, '');
                $exists = Database::scalar('SELECT id FROM company_settings WHERE company_id = ? AND setting_key = ?', [$co, $key]);
                if ($exists) {
                    Database::update('company_settings', ['setting_value' => $val, 'updated_at' => Database::now()], 'id = ?', [(int) $exists]);
                } else {
                    Database::insert('company_settings', ['company_id' => $co, 'setting_group' => 'general', 'setting_key' => $key, 'setting_value' => $val, 'created_at' => Database::now(), 'updated_at' => Database::now()]);
                }
            }

            AuditLogger::log('settings.updated', 'companies', $co, 'Updated company configuration & preferences.');
            Response::redirect('/settings', 'success', 'Settings saved successfully.');
        } catch (\Throwable $e) {
            Response::redirect('/settings', 'danger', $e->getMessage());
        }
    }
}
