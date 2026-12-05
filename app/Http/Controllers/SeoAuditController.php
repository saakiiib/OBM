<?php namespace App\Http\Controllers;

use App\Models\SeoAuditReport;
use App\Services\{AdminActivity, SeoAudit};

class SeoAuditController
{
    public function index()
    {
        return view('admin.seo-audit', [
            'latest' => SeoAuditReport::orderByDesc('run_at')->orderByDesc('id')->first(),
            'reports' => SeoAuditReport::orderByDesc('run_at')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function run()
    {
        $report = (new SeoAudit)->record('manual');
        AdminActivity::record('run', 'seo_audit', $report->id, ['healthy' => $report->healthy()]);

        return redirect('/admin/seo-audit')->with(
            'success',
            $report->healthy()
                ? 'SEO audit completed. No invalid-source, missing-summary or expired content found.'
                : 'SEO audit completed. Issues were found; review the latest report below.'
        );
    }
}
