<?php

namespace App\Http\Controllers;

use App\Services\GrossSalaryImport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class GrossSalaryImportController extends Controller
{
    private function school(Request $request): int
    {
        $u=$request->user();
        abort_unless($u && $u->status && $u->school_id && $u->hasRole('Super Admin'),403);
        return (int)$u->school_id;
    }
    private function getPreview(Request $r,int $school): array
    {
        $p=$r->session()->get('gross_salary_import');
        abort_unless($p && isset($p['original'],$p['reviewed']) && $p['school']===$school && $p['actor']===$r->user()->id && $p['expires']>=time()
            && is_string($r->input('token')) && hash_equals($p['token'],$r->input('token')),422,'Preview expired. Upload again.');
        return $p;
    }
    public function index(Request $request)
    {
        $this->school($request);
        return response()->view('hr-payroll.processing.gross-import',['plan'=>null,'date'=>'2026-11-01'])->header('Cache-Control','no-store');
    }
    public function preview(Request $r,GrossSalaryImport $import)
    {
        $school=$this->school($r);
        try {
            if($r->filled('token')) {
                $p=$this->getPreview($r,$school);
                $d=$r->validate(['choices'=>'required|array','choices.*'=>'required|string|max:20','joining'=>'nullable|array','joining.*'=>'nullable|date_format:Y-m-d']);
                $selected=[];
                foreach($p['original'] as $i=>$row) {
                    $choice=$d['choices'][$i]??'skip';
                    if($choice==='skip') continue;
                    if($choice!=='auto' && $choice!=='create' && !ctype_digit($choice)) throw new RuntimeException('Invalid employee selection.');
                    $row['choice']=$choice;
                    if($choice==='create') $row['joining_date']=$d['joining'][$i]??'';
                    $selected[]=$row;
                }
                if(!$selected) throw new RuntimeException('Select at least one CSV employee.');
                $plan=$import->preview($school,$p['date'],$selected);
                $p['rows']=$selected;$p['hash']=$plan['hash'];$p['reviewed']=true;
                $p['token']=Str::random(48);$p['expires']=time()+1800;
                $r->session()->put('gross_salary_import',$p);
                return response()->view('hr-payroll.processing.gross-import',['plan'=>$plan,'date'=>$p['date'],'token'=>$p['token'],'reviewed'=>true,'skipped'=>count($p['original'])-count($selected)])->header('Cache-Control','no-store');
            }
            $d=$r->validate(['effective_from'=>'required|date_format:Y-m-d','files'=>'required|array|min:1|max:10','files.*'=>'required|file|max:2048']);
            $r->session()->forget('gross_salary_import');
            $rows=GrossSalaryImport::read(array_map(fn($f)=>$f->getRealPath(),$d['files']));
            $plan=$import->preview($school,$d['effective_from'],$rows);
            $token=Str::random(48);
            $r->session()->put('gross_salary_import',['token'=>$token,'school'=>$school,'actor'=>$r->user()->id,'date'=>$d['effective_from'],'original'=>$rows,'rows'=>$rows,'hash'=>$plan['hash'],'reviewed'=>false,'expires'=>time()+1800]);
            return response()->view('hr-payroll.processing.gross-import',['plan'=>$plan,'date'=>$d['effective_from'],'token'=>$token,'reviewed'=>false,'employees'=>$import->employees($school)])->header('Cache-Control','no-store');
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('hr-payroll.gross-import')->withErrors(['import'=>'Database preview failed. Check Phase 1C migration.']);
        } catch (RuntimeException $e) {
            return redirect()->route('hr-payroll.gross-import')->withErrors(['import'=>$e->getMessage()]);
        }
    }
    public function apply(Request $r,GrossSalaryImport $import)
    {
        $school=$this->school($r);
        $r->validate(['token'=>'required|string','confirm'=>'accepted']);
        $p=$this->getPreview($r,$school);
        abort_unless($p['reviewed'],422,'Review selected records first.');
        $r->session()->forget('gross_salary_import');
        try {
            $count=$import->apply($school,$p['date'],$p['rows'],$p['hash']);
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('hr-payroll.gross-import')->withErrors(['import'=>'Import rolled back due to a database conflict. Preview again.']);
        } catch (RuntimeException $e) {
            return redirect()->route('hr-payroll.gross-import')->withErrors(['import'=>$e->getMessage()]);
        }
        return redirect()->route('hr-payroll.gross-import')->with('success',$count.' employee records changed. Skipped records, login accounts, finalized payslips and payments are unchanged.');
    }
}
