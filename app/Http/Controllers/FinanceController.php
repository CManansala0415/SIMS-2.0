<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
Use DateTime;

class FinanceController extends Controller
{
    public function getSetSeries($id){

        if($id == 0){
  
            $query1 = DB::table('def_accounts_series as dcs')
                     ->leftJoin('def_employee as emp', 'dcs.sr_cashierid','=','emp.emp_accid') 
                     ->select(
                            'dcs.*',
                            'emp.emp_id',
                            \DB::raw("CONCAT_WS(' ', emp.emp_firstname, emp.emp_middlename, emp.emp_lastname, emp.emp_suffixname) AS fullname")
                        )
                     ->where('emp.emp_status','=', 1)
                     ->where('sr_receipt', '=',  1)
                     ->where('dcs.sr_status','=', 1)
                     ->get();
            $query2 = DB::table('def_accounts_series as dcs')
                    ->leftJoin('def_employee as emp', 'dcs.sr_cashierid','=','emp.emp_accid') 
                    ->select(
                        'dcs.*',
                        'emp.emp_id',
                        \DB::raw("CONCAT_WS(' ', emp.emp_firstname, emp.emp_middlename, emp.emp_lastname, emp.emp_suffixname) AS fullname")
                    )
                    ->where('emp.emp_status','=', 1)
                    ->where('sr_receipt', '=',  2)
                    ->where('dcs.sr_status','=', 1)
                    ->get();

            return [
                'or_series' => $query1,
                'pr_series' => $query2
            ];

        }else{
            $query1 = DB::table('def_accounts_series')
                    ->where('sr_cashierid', '=',  $id)
                    ->where('sr_receipt', '=',  1)
                    ->where('sr_status', '=',  1)
                    ->get();
            $query2 = DB::table('def_accounts_series')
                    ->where('sr_cashierid', '=',  $id)
                    ->where('sr_receipt', '=',  2)
                    ->where('sr_status', '=',  1)
                    ->get();
            return [
                'or_series' => $query1,
                'pr_series' => $query2
            ];
        }
        
        

    }

    public function saveSetSeries(Request $request,  $mode){

        try{

            //date time saving last to fix naten
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');

            if($request->input('sr_mode') == 1){
                if($request->input('sr_receipt') == 1){
                    $query = DB::table('def_accounts_series')->insert([
                        'sr_cashierid' => $request->input('cashierId'),
                        'sr_receipt' => $request->input('sr_receipt'),
                        'sr_prefix' => $request->input('sr_or_prefix'),
                        'sr_year' => $request->input('sr_or_year'),
                        'sr_start' => $request->input('sr_or_start'),
                        'sr_end' => $request->input('sr_or_end'),
                        'sr_addedby' =>$request->input('sr_user'),
                        'sr_dateadded' =>$date,
                    ]);
                }else{
                    $query = DB::table('def_accounts_series')->insert([
                        'sr_cashierid' => $request->input('cashierId'),
                        'sr_receipt' => $request->input('sr_receipt'),
                        'sr_prefix' => $request->input('sr_pr_prefix'),
                        'sr_year' => $request->input('sr_pr_year'),
                        'sr_start' => $request->input('sr_pr_start'),
                        'sr_end' => $request->input('sr_pr_end'),
                        'sr_addedby' =>$request->input('sr_user'),
                        'sr_dateadded' =>$date,
                    ]);
                }
                $query? $status = 200 : $status = 500;

            }else if ($request->input('sr_mode') == 2){
                if($request->input('sr_receipt') == 1){
                    $query = DB::table('def_accounts_series')
                    ->where('sr_id', '=',  $request->input('sr_id'))
                    ->update([
                        'sr_cashierid' => $request->input('cashierId'),
                        'sr_prefix' => $request->input('sr_or_prefix'),
                        'sr_year' => $request->input('sr_or_year'),
                        'sr_start' => $request->input('sr_or_start'),
                        'sr_end' => $request->input('sr_or_end'),
                        'sr_updatedby' =>$request->input('sr_user'),
                        'sr_dateupdated' =>$date,
                    ]);
                }else{
                    $query = DB::table('def_accounts_series')
                    ->where('sr_id', '=',  $request->input('sr_id'))
                    ->update([
                        'sr_cashierid' => $request->input('cashierId'),
                        'sr_prefix' => $request->input('sr_pr_prefix'),
                        'sr_year' => $request->input('sr_pr_year'),
                        'sr_start' => $request->input('sr_pr_start'),
                        'sr_end' => $request->input('sr_pr_end'),
                        'sr_updatedby' =>$request->input('sr_user'),
                        'sr_dateupdated' =>$date,
                    ]);

                }
                $query? $status = 200 : $status = 500;

            }else{
                 $query = DB::table('def_accounts_series')
                        ->where('sr_id','=', $request->input('sr_id'))
                        ->delete();
                $query? $status = 200 : $status = 500;
            }

            return $data = [
                'data' => $request->all(),
                'sr_mode' => $request->input('sr_mode'),
                'status' => $status
            ];
        }
        catch (Exception $ex) {
            return $data = [
                'data' => 'No Data',
                'status' => 500,
            ];
        }

    }

    public function getUsedSeries($seriesstart, $seriesend, $year, $prefix){
        try{
            // $query = DB::table('def_accounts_payment')
            // ->whereBetween('acy_series_pattern', [$seriesstart, $seriesend])
            // ->orderBy('acy_id','DESC')
            // ->where('acy_series_year','=',$year)
            // ->where('acy_status','=',1)
            // ->get(); 
            // 
            // // bring this back if nag convert na sa int eto ALTER TABLE def_accounts_payment
            // MODIFY acy_series_pattern INT;query run first then ito gamitin

            $query = DB::table('def_accounts_payment')
            ->whereRaw('CAST(acy_series_pattern AS UNSIGNED) BETWEEN ? AND ?', [
                $seriesstart,
                $seriesend
            ])
            ->where('acy_series_year', $year)
            ->where('acy_status', 1)
            ->orderBy('acy_id', 'DESC')
            ->get();


            $query? $status = 200 : $status = 500;

             return $data = [
                'data' => $query,
                'status' => $status
            ];
        }catch (Exception $ex) {
            return $data = [
                'data' => 'No Data',
                'status' => 500,
            ];
        }

    }

    public function getCashiersDetails($id){
        try{
            $query = DB::table('def_employee')
            ->where('emp_depid','=',$id)
            ->where('emp_status','=',1)
            ->get();

            $query? $status = 200 : $status = 500;

             return $data = [
                'data' => $query,
                'status' => $status
            ];
            
        }catch (Exception $ex) {
            return $data = [
                'data' => 'No Data',
                'status' => 500,
            ];
        }

    }

    public function getCollectionStatus(){
        try {
            // Fetch record
            $query = DB::table('def_command_center')
                ->where('sett_code', 'cs_12')
                ->first();

            $query? $status = 200 : $status = 500;

            return [
                'data' => $query,
                'status' => $status
            ];

        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }     
    }
    public function turnOffCollection(Request $request){
        try {
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');

            // Update status (0 or 1)
            $query = DB::table('def_command_center')
                ->where('sett_code', 'cs_12')
                ->update([
                    'sett_status'    =>  $request->input('status'),
                    'sett_updatedby' =>  $request->input('user_id'),
                    'sett_dateupdated' => $date,
                ]);

            $query? $status = 200 : $status = 500;

            return [
                'data' => $request->input('status'),
                'status' => $status
            ];


        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function getAccountsFee($id, $desc){
        try {

            $query = DB::table('def_accounts_fee')
            ->select(  
                'def_accounts_fee.*',
            )->orderBy('def_accounts_fee.acf_id','DESC')
            ->where('def_accounts_fee.acf_status', '=' , 1)
            ->get();

            $query? $status = 200 : $status = 500;

            return [
                'data' => $query,
                'status' => $status
            ];


        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

     public function getTuitionInformation($limit, $offset, $mode, $item){
        try {

            switch($mode){
                case 1:
                    break;
                case 2:
                    $query = DB::table('def_accounts_tuition_header as act')
                    ->leftJoin('def_program as course', 'act.act_course', '=', 'course.prog_id')
                    ->leftJoin('sett_degree_types as program', 'act.act_program', '=', 'program.dtype_id')
                    ->leftJoin('def_gradelvl as gradelvl', 'act.act_gradelvl', '=', 'gradelvl.grad_id')
                    ->leftJoin('def_section as section', 'act.act_section', '=', 'section.sec_id')      
                    ->leftJoin('sett_quarter as quarter', 'act.act_sem', '=', 'quarter.quar_id')      
                    ->select(
                        'act.*',
                        'prog_name as prog_code',
                        'grad_name as gradelvl_desc',
                        'sec_name as sec_desc',
                        'dtype_desc as prog_desc',
                        'quar_desc as quar_desc'
                    )
                    ->where('act.act_description', 'like', '%' . $item . '%')
                    ->limit($limit)
                    ->offset($offset)
                    ->get();

                    $count = $query->count();
                    break;

                default:
                    $query = DB::table('def_accounts_tuition_header as act')
                    ->leftJoin('def_program as course', 'act.act_course', '=', 'course.prog_id')
                    ->leftJoin('sett_degree_types as program', 'act.act_program', '=', 'program.dtype_id')
                    ->leftJoin('def_gradelvl as gradelvl', 'act.act_gradelvl', '=', 'gradelvl.grad_id')
                    ->leftJoin('def_section as section', 'act.act_section', '=', 'section.sec_id')      
                    ->leftJoin('sett_quarter as quarter', 'act.act_sem', '=', 'quarter.quar_id')      
                    ->select(
                        'act.*',
                        'prog_name as prog_code',
                        'grad_name as gradelvl_desc',
                        'sec_name as sec_desc',
                        'dtype_desc as prog_desc',
                        'quar_desc as quar_desc'
                    )
                    // ->where('act_status', '=' , 1)
                    ->limit($limit)
                    ->offset($offset)
                    ->get();

                    $count = DB::table('def_accounts_tuition_header')
                    // ->where('act_status', '=' , 1)
                    ->count();
                    break;
            }

            $query? $status = 200 : $status = 500;

            return [
                'data' => $query,
                'count' => $count,
                'status' => $status
            ];


        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function editAccountingTuition(Request $request){
        try {
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');

            if ($request->input('act_mode') == 'edit') {

                $query = DB::table('def_accounts_tuition_header')
                    ->where('act_id', $request->input('act_id'))
                    ->update([
                        'act_description' => $request->input('act_description'),
                        'act_course'      => $request->input('act_course'),
                        'act_program'     => $request->input('act_program'),
                        'act_type'        => $request->input('act_type'),
                        'act_sem'         => $request->input('act_sem'),
                        'act_section'     => $request->input('act_section'),
                        'act_gradelvl'    => $request->input('act_gradelvl'),
                        'act_updatedby'   => $request->input('act_user'),
                        'act_curriculum'   => $request->input('act_curriculum'),
                        'act_dateupdated' => $date,
                        
                    ]);

            } elseif ($request->input('act_mode') == 'delete') {

                $query = DB::table('def_accounts_tuition_header')
                    ->where('act_id', $request->input('act_id'))
                    ->delete();

            } elseif ($request->input('act_mode') == 'charge') {
                $query = DB::table('def_accounts_tuition_header')
                    ->where('act_id', $request->input('act_id'))
                    ->update([
                        'act_status'    => $request->input('act_status'),                     // ✅ deactivate
                        'act_updatedby' => $request->input('act_user'),
                        'act_dateupdated' => $date,
                    ]);
            } 
            
            else {
                $randomizer = uniqid();
                $headerid = 'acct-' .  $randomizer;

                $query = DB::table('def_accounts_tuition_header')
                    ->insert([
                        'act_description' => $request->input('act_description'),
                        'act_headerid' => $headerid,
                        'act_course'      => $request->input('act_course'),
                        'act_program'     => $request->input('act_program'),
                        'act_type'        => $request->input('act_type'),
                        'act_sem'         => $request->input('act_sem'),
                        'act_section'     => $request->input('act_section'),
                        'act_gradelvl'    => $request->input('act_gradelvl'),
                        'act_addedby'     => $request->input('act_user'),
                        'act_curriculum'   => $request->input('act_curriculum'),
                        'act_dateadded'   => $date,
                    ]);
            }

           
            $query? $status = 200 : $status = 500;

            return [
                'data' => $request->all(),
                'status' => $status
            ];


        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function saveTuitionTemplate(Request $request, $mode){
        try {
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');

            if($mode == 1){ // means update or insert
                foreach ($request->all() as $item) {
                    $randomizer = uniqid();
                    $custid = 'custid-' .  $randomizer;

                    if ($item['item_mode'] == 'update') {
                        $query = DB::table('def_accounts_tuition_template')
                        ->where('tuitemp_id','=', $item['tuitemp_id'])
                        ->update([
                            'tuitemp_headerid'   => $item['tuitemp_headerid'] ?? null,
                            'tuitemp_itemid'     => $item['tuitemp_itemid'] ?? null,
                            'tuitemp_subjid'     => $item['tuitemp_subjid'] ?? null,
                            'tuitemp_custid'     => (
                                !empty($item['tuitemp_itemid']) || !empty($item['tuitemp_subjid'])
                            ) ? null : $custid,
                            'tuitemp_quantity'     => $item['tuitemp_quantity'] ?? null,
                            'tuitemp_disc_type'     => $item['tuitemp_disc_type'] ?? null,
                            'tuitemp_custype'     => $item['tuitemp_custype'] ?? null,
                            'tuitemp_desc'       => $item['tuitemp_desc'] ?? null,
                            'tuitemp_price'      => $item['tuitemp_price'] ?? null,
                            'tuitemp_lec_price'      => $item['tuitemp_lec_price'] ?? null,
                            'tuitemp_lab_price'      => $item['tuitemp_lab_price'] ?? null,
                            'tuitemp_lec'      => $item['tuitemp_lec'] ?? null,
                            'tuitemp_lab'      => $item['tuitemp_lab'] ?? null,
                            'tuitemp_sem'      => $item['tuitemp_sem'] ?? null,
                            'tuitemp_gradelvl'      => $item['tuitemp_gradelvl'] ?? null,
                            'tuitemp_updatedby'    => $item['tuitemp_user'] ?? null,
                            'tuitemp_dateupdated'  => $date,
                            'tuitemp_subjcode' => $item['tuitemp_subjcode'] ?? null,
                            'tuitemp_extra' => $item['tuitemp_extra'] ?? null,
                        ]);

                    }else {
                        $query = DB::table('def_accounts_tuition_template')
                        ->insert([
                            'tuitemp_headerid'   => $item['tuitemp_headerid'] ?? null,
                            'tuitemp_itemid'     => $item['tuitemp_itemid'] ?? null,
                            'tuitemp_subjid'     => $item['tuitemp_subjid'] ?? null,
                            'tuitemp_custid'     => (
                                !empty($item['tuitemp_itemid']) || !empty($item['tuitemp_subjid'])
                            ) ? null : $custid,
                            'tuitemp_quantity'     => $item['tuitemp_quantity'] ?? null,
                            'tuitemp_custype'     => $item['tuitemp_custype'] ?? null,
                            'tuitemp_desc'       => $item['tuitemp_desc'] ?? null,
                            'tuitemp_price'      => $item['tuitemp_price'] ?? null,
                            'tuitemp_lec_price'      => $item['tuitemp_lec_price'] ?? null,
                            'tuitemp_lab_price'      => $item['tuitemp_lab_price'] ?? null,
                            'tuitemp_lec'      => $item['tuitemp_lec'] ?? null,
                            'tuitemp_lab'      => $item['tuitemp_lab'] ?? null,
                            'tuitemp_sem'      => $item['tuitemp_sem'] ?? null,
                            'tuitemp_gradelvl'      => $item['tuitemp_gradelvl'] ?? null,
                            'tuitemp_addedby'    => $item['tuitemp_user'] ?? null,
                            'tuitemp_dateadded'  => $date,
                            'tuitemp_subjcode' => $item['tuitemp_subjcode'] ?? null,
                            'tuitemp_extra' => $item['tuitemp_extra'] ?? null
                        ]);
                    }

                    
                }
            }else{
                $query = DB::table('def_accounts_tuition_template')
                ->where('tuitemp_id','=', $request->input('tuitemp_id'))
                ->delete();
            }

            $query? $status = 200 : $status = 500;

            return [
                'data' => $request->all(),
                'status' => $status
            ];


        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function getTuitionTemplate($id){
        try {

            $query = DB::table('def_accounts_tuition_template as tt')
            ->leftJoin('def_accounts_tuition_header as th', 'tt.tuitemp_headerid', '=', 'th.act_id') 
            ->leftJoin('def_program as course', 'th.act_course', '=', 'course.prog_id')
            ->leftJoin('sett_degree_types as program', 'th.act_program', '=', 'program.dtype_id')
            ->leftJoin('def_gradelvl as gradelvl', 'tt.tuitemp_gradelvl', '=', 'gradelvl.grad_id')
            ->leftJoin('def_section as section', 'th.act_section', '=', 'section.sec_id')           
            ->leftJoin('def_subject as subject', 'tt.tuitemp_subjid', '=', 'subject.subj_id')           
            ->select(
                'tt.*',
                'th.*',
                'course.prog_name as prog_code',
                'gradelvl.grad_name as gradelvl_desc',
                'subject.subj_name',
                'subject.subj_code',
                'program.dtype_desc as prog_desc'
            )
            // ->where('th.act_status', '=' , 1)
            ->where('tt.tuitemp_headerid','=',$id)
            ->where('tt.tuitemp_status', '=' , 1)
            ->orderBy('tt.tuitemp_id')
            ->get();

            $query? $status = 200 : $status = 500;

            return [
                'data' => $query,
                'status' => $status
            ];


        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    
    public function getSubjectsFromRegistrar($course, $gradelvl, $sem, $curr)
    {
        try {
            $query = DB::table('def_curriculum_tags as dt')
            ->leftJoin('def_curriculum as dc', 'dt.currtag_currid', '=', 'dc.curr_id')
            ->leftJoin('def_subject as sj', 'dt.currtag_subjid', '=', 'sj.subj_id')
            ->select('dt.*', 'dc.*' , 'sj.*')
            ->when($course != 0, function ($q) use ($course) {
                $q->where('dc.curr_progid', $course);
            })
            ->when($gradelvl != 0, function ($q) use ($gradelvl) {
                $q->where('dt.currtag_gradelvl', $gradelvl);
            })
            ->when($sem != 0, function ($q) use ($sem) {
                $q->where('dt.currtag_sem', $sem);
            })
            ->where('dc.curr_id','=',$curr)
            ->get();

            $query? $status = 200 : $status = 500;

            return [
                'data' => $query,
                'status' => $status
            ];


        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function getChargesTemplateHeader($curriculum, $sem, $program, $course, $gradelvl, $section)
    {
        try {

            $query = DB::table('def_accounts_tuition_header as th')
                ->where('th.act_status', 1)
                ->where(function($q) use ($curriculum) {
                    $q->where('th.act_curriculum', $curriculum)
                    ->orWhere('th.act_curriculum', 0);
                })
                ->where(function($q) use ($sem) {
                    $q->where('th.act_sem', $sem)
                    ->orWhere('th.act_sem', 0);
                })
                ->where(function($q) use ($program) {
                    $q->where('th.act_program', $program)
                    ->orWhere('th.act_program', 0);
                })
                ->where(function($q) use ($course) {
                    $q->where('th.act_course', $course)
                    ->orWhere('th.act_course', 0);
                })
                ->where(function($q) use ($gradelvl) {
                    $q->where('th.act_gradelvl', $gradelvl)
                    ->orWhere('th.act_gradelvl', 0);
                })
                ->where(function($q) use ($section) {
                    $q->where('th.act_section', $section)
                    ->orWhere('th.act_section', 0);
                })
                ->get();

            // 🟦 Collect getTuitionTemplate results
            $templateResults = [];

            foreach ($query as $item) {
                $id = $item->act_id;
                $templateResults[$id] = $this->getTuitionTemplate($id);  // 👍 correct way
            }

            $status = $query->isNotEmpty() ? 200 : 500;

            return [
                'data' => $query,
                'template' => $templateResults,
                'curriculum' => $curriculum,
                'sem' => $sem,
                'program' => $program,
                'gradelvl' => $gradelvl,
                'section' => $section,
                'status' => $status
            ];

        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'template' => [],
                'curriculum' => $curriculum,
                'sem' => $sem,
                'program' => $program,
                'gradelvl' => $gradelvl,
                'section' => $section,
                'status' => 500
            ];
        }
    }

    public function getSubjectRate(Request $params)
    {
        try {
           if($params->mode == 2){
            if($params->course == 0){
                $query = DB::table('def_subject')
                ->where('subj_id', $params->id)
                ->where('subj_status', 1)
                ->get();

            }else{
                $query = DB::table('def_subject_rate')
                ->where('subjrate_subjid', $params->id)
                ->where('subjrate_course', $params->course)
                ->where('subjrate_status', 1)
                ->get();
            }

            $query? $status = 200 : $status = 500;  

           }else{
             $query = DB::table('def_subject_rate')
                ->where('subjrate_status', 1)
                ->get();

             $query? $status = 200 : $status = 500;      
           }

            return [
                'data' => $query,
                'status' => $status
            ];

        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }

    }

    public function getTotalCharges($curr, $sem, $program, $course, $gradelvl, $section, $enrid, $personid){
            $financedata = $this->getChargesTemplateHeader(
                $curr ?: 0,
                $sem ?: 0,
                $program ?: 0,
                $course ?: 0,
                $gradelvl ?: 0,
                $section ?: 0,
                $enrid ?: 0
            );

            $scholarship = $this->getScholarshipDetails($personid,$enrid);
            $othercharges = $this->getOtherChargesDetails($personid,$enrid);
            $defaultrate = DB::table('def_subject_rate')
                            ->where('subjrate_status', 1)
                            ->where('subjrate_course', $course)
                            ->get();

            $scholarshipdata = [];
            foreach ($scholarship['raw'] as $row) {
                 $scholarshipdata[] = $row;
            }

            $otherchargesdata = [];
            foreach ($othercharges['raw'] as $row) {
                 $otherchargesdata[] = $row;
            }

            $defaultratedata = [];
            foreach ($defaultrate as $row) {
                 $defaultratedata[] = $row;
            }

            /*
            |--------------------------------------------------------------------------
            | Flatten template data (same as Object.values + push in Vue)
            |--------------------------------------------------------------------------
            */
            $templatePricesData = [];
            foreach ($financedata['template'] as $template) {
                foreach ($template['data'] as $row) {
                    $templatePricesData[] = $row;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Get milestone data
            |--------------------------------------------------------------------------
            */
            $milestone = new RegistrarController();
            $milestonedata = $milestone->getMilestone(
               $enrid
            );

            /*
            |--------------------------------------------------------------------------
            | Merge milestone + template and compute totals
            |--------------------------------------------------------------------------
            */
            $overall_amount = 0;
            $subjects_amount = 0;
            $misc_amount = 0;
            $item_amount = 0;
            $lab_amount = 0;
            $lec_amount = 0;
            $deductions_fixed = 0;
            $deductions_percent = 0;
            $computed_percent = 0;
            $other_charges_percent = 0;
            $other_charges_fixed = 0;
            $mergedMilestones = [];

            foreach ($milestonedata as $ms) {

                $template = null;
                // Find matching template by subject ID
                foreach ($templatePricesData as $tp) {
                    if (
                        isset($tp->tuitemp_subjid, $ms->mi_subjid) &&
                        (int) $tp->tuitemp_subjid === (int) $ms->mi_subjid
                    ) {
                        $template = $tp;
                        break;
                    }
                }
                
                $drate = null;
                // Find matching default rate by subject ID sa subjects_rate table
                foreach ($defaultratedata as $dr) {
                    if (
                        isset($dr->subjrate_subjid, $ms->mi_subjid) &&
                        (int) $dr->subjrate_subjid === (int) $ms->mi_subjid
                    ) {
                        $drate = $dr;
                        break;
                    }
                }

                $total_price = 0;
                $mergedItem  = clone $ms; // copy object safely


                if ($template) { 
                    // Merge template fields into milestone
                    foreach (get_object_vars($template) as $key => $value) {
                        $mergedItem->$key = $value;
                    }
 
                    // if pe 2 nstp 1, means yung lab is 1 unit lang, so 1 lec unit = 1 fee unit, pero kung hindi extra, 1 lec unit = 3 fee unit, 1 lab unit = 3 fee unit
                    $computedLab = 0;
                    if($template->tuitemp_extra == 1 || $template->tuitemp_extra == 2 || $template->tuitemp_extra == 3){
                        $computedLab = $template->tuitemp_lab * 1;
                    } else {
                        $computedLab = $template->tuitemp_lab * 3;
                    }

                    // Compute from template
                    $total_price =
                        ((float) ($template->tuitemp_lec_price ?? 0) * (float) ($template->tuitemp_lec ?? 0)) +
                        ((float) ($template->tuitemp_lab_price ?? 0) * (float) ($computedLab ?? 0));

                    // compute lab and lec total
                    $lab_amount += ((float) ($template->tuitemp_lab_price ?? 0) * (float) ($computedLab ?? 0));
                    $lec_amount += ((float) ($template->tuitemp_lec_price ?? 0) * (float) ($template->tuitemp_lec ?? 0));

                    // Ensures template exists in UI
                    $mergedItem->tuitemp_id = $template->tuitemp_id;

                } else {

                    $computedLab = 0;
                    if($ms->subj_extra == 1 || $ms->subj_extra == 2 || $ms->subj_extra == 3){
                        $computedLab = $ms->subj_lab_units * 1;
                    } else {
                        $computedLab = $ms->subj_lab_units * 3;
                    }
                    
                    // Fallback to milestone rates, check muna if nasa subject_rate table, if wala, use milestone rates

                    if($drate){
                        $total_price =((float) ($drate->subjrate_lec_rate ?? 0) + (float) ($drate->subjrate_lab_rate ?? 0));
                        $lab_amount += ((float) ($drate->subjrate_lab_rate ?? 0) * (float) ($computedLab ?? 0));
                        $lec_amount += ((float) ($drate->subjrate_lec_rate ?? 0) * (float) ($ms->subj_lec_units ?? 0)); //ms kunin dahil nandun lec value
                    }else{
                        $total_price =
                        ((float) ($ms->subj_lec_rate ?? 0) * (float) ($ms->subj_lec_units ?? 0)) +
                        ((float) ($ms->subj_lab_rate ?? 0) * (float) ($computedLab ?? 0));

                        $lab_amount += ((float) ($ms->subj_lab_rate ?? 0) * (float) ($computedLab ?? 0));
                        $lec_amount += ((float) ($ms->subj_lec_rate ?? 0) * (float) ($ms->subj_lec_units ?? 0));
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | APPLY CONDITION HERE, mi_tag 1 means exclude from total cost, already taken
                |--------------------------------------------------------------------------
                */
                if ((int) ($ms->mi_tag ?? 0) !== 1) {
                    $overall_amount += $total_price;
                    $subjects_amount += $total_price;
                }

                // Always attach total_price for UI
                // $mergedItem->total_price = $total_price;
                // $mergedMilestones[] = $mergedItem;
            }

            foreach ($templatePricesData as $tp) {
                // for items and other charges without subject ID
                if (empty($tp->tuitemp_subjid) && $tp->tuitemp_custype == 3) {
                    $overall_amount += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
                    $misc_amount += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
                }
                if (empty($tp->tuitemp_subjid) && $tp->tuitemp_custid == null) {
                    $overall_amount += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
                    $item_amount += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
                }
            }

            foreach ($templatePricesData as $tp) {
                if (empty($tp->tuitemp_subjid) && $tp->tuitemp_custype == 4) {
                    
                    if ($tp->tuitemp_disc_type == 1) {
                        $deductions_percent += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
                    }else{
                        $deductions_fixed += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
                    }
                }
            }

            foreach ($scholarshipdata as $tp) {
                if ($tp->sch_type == 1) {
                    $deductions_percent += (float) ($tp->sch_value ?? 0);
                }else{
                    $deductions_fixed += (float) ($tp->sch_value ?? 0);
                }
            }

            foreach ($otherchargesdata as $tp) {
                if ($tp->oth_type == 1) {
                    $other_charges_percent += (float) ($tp->oth_value ?? 0);
                }else{
                    $other_charges_fixed += (float) ($tp->oth_value ?? 0);
                }
            }

            $chargeAmount = ($other_charges_fixed + ($overall_amount * ($other_charges_percent / 100)));
                    
            return [
                'subjects_amount' => $subjects_amount,
                'scholarship' => $scholarshipdata,
                'othercharges' => $otherchargesdata,
                'misc_amount' => $misc_amount,
                'item_amount' => $item_amount,
                'lab_amount' => $lab_amount,
                'lec_amount' => $lec_amount,
                'deductions' => $deductions_fixed + ($overall_amount * ($deductions_percent / 100)),
                'percent' => $deductions_percent,
                'overall_amount' => ($overall_amount + $chargeAmount) - ($deductions_fixed + ($overall_amount * (float) ($deductions_percent / 100))),
                'status' => 200
            ];
    }

    public function getStudentAccount($perid, $enrid){
        try {
            $query1 = DB::table('def_accounts_settlement')
            ->where('acs_personid', '=' , $perid)
            // ->where('acs_enrid', '=' , $enrid)
            ->get();

            $query2 = DB::table('def_accounts_student as das')
            ->leftJoin('def_subject as subj', 'das.soa_subjid', '=', 'subj.subj_id')
            ->leftJoin('def_person as person', 'das.soa_personid', '=', 'person.per_id')
            ->leftJoin('def_program as course', 'das.soa_course', '=', 'course.prog_id')
            ->leftJoin('sett_degree_types as program', 'das.soa_program', '=', 'program.dtype_id')
            ->leftJoin('def_gradelvl as gradelvl', 'das.soa_gradelvl', '=', 'gradelvl.grad_id')
            ->leftJoin('sett_quarter as quarter', 'das.soa_quarter', '=', 'quarter.quar_id')
            ->leftJoin('def_section as section', 'das.soa_section', '=', 'section.sec_id')
            ->leftJoin('def_student_identification as studid', 'das.soa_personid', '=', 'studid.ident_personid')
            ->select(
                'das.*',
                'subj.*',
                'person.per_id',
                'person.per_firstname',
                'person.per_middlename',
                'person.per_lastname',
                'person.per_suffixname',
                'person.per_email',
                'person.per_profile',
                'course.prog_code',
                'course.prog_name',
                'studid.ident_identification as student_id',
                'program.dtype_desc as program_desc',
                'gradelvl.grad_name as gradelvl_desc',
                'quarter.quar_desc as quarter_desc',
                'section.sec_name as section_name', 
                \DB::raw("CONCAT_WS(' ', person.per_firstname, person.per_middlename, person.per_lastname, person.per_suffixname) AS fullname")
            )
            ->where('das.soa_personid', '=' , $perid)
            // ->where('das.soa_enrid', '=' , $enrid)
            ->get();

            $query1 && $query2? $status = 200 : $status = 500;

            return [
                'student_settlement' => $query1,
                'student_account' => $query2,
                'status' => $status
            ];

        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function generateStudentAccount($milestonedata, $templatePricesData, $settlement){
        try {
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');

            $firstMilestone = $milestonedata[0];
            $settlementData = $settlement[0];

            foreach ($templatePricesData as $price) {

                $query = DB::table('def_accounts_student')
                ->insert([
                    'soa_enrid' => $firstMilestone->enr_id,
                    'soa_personid' => $firstMilestone->enr_personid,

                    'soa_headerid' => $price->act_headerid ?? 'milestone-'.$firstMilestone->enr_id, // if from template, use headerid, else use milestone id with prefix
                    'soa_curriculum' => $firstMilestone->enr_curriculum ?? null,
                    'soa_quarter' => $firstMilestone->enr_quarter ?? null,
                    'soa_program' => $firstMilestone->enr_program ?? null,
                    'soa_course' => $firstMilestone->enr_course ?? null,
                    'soa_gradelvl' => $firstMilestone->enr_gradelvl ?? null,
                    'soa_dateenrolled' => $firstMilestone->enr_dateenrolled ?? null,
                    'soa_enrolledby' => $firstMilestone->enr_enrby ?? null,
                    'soa_section' => $firstMilestone->enr_section ?? null,
                    'soa_actid' => $price->tuitemp_id ?? null,
                    'soa_acsid' => $settlementData->acs_id ?? null,
                    'soa_itemid' => $price->tuitemp_itemid ?? null,
                    'soa_subjid' => $price->tuitemp_subjid ?? null,
                    'soa_custid' => $price->tuitemp_custid ?? null,
                    'soa_custype' => $price->tuitemp_custype ?? null,
                    'soa_desc' => $price->tuitemp_desc ?? null,
                    'soa_price' => $price->tuitemp_price ?? null,
                    'soa_quantity' => $price->tuitemp_quantity ?? null,
                    'soa_disc_type' => $price->tuitemp_disc_type ?? 0,
                    'soa_lec_price' => $price->tuitemp_lec_price ?? null,
                    'soa_lab_price' => $price->tuitemp_lab_price ?? null,
                    'soa_lec' => $price->tuitemp_lec ?? 0,
                    'soa_lab' => $price->tuitemp_lab ?? 0,
                    'soa_subjcode' => $price->tuitemp_subjcode ?? null,
                    'soa_addedby' => $price->tuitemp_updatedby ?? null,
                    'soa_dateadded' => $date,
                ]);
            }

            // $query = DB::table('def_accounts_settlement')
            // ->insert([
            //     'acs_personid' => $request->input('acs_personid'),
            //     'acs_description' => $request->input('acs_description'),
            //     'acs_amount' => $request->input('acs_amount'),
            //     'acs_addedby' => $request->input('acs_user'),
            //     'acs_dateadded' => $date,
            // ]);

            // $query? $status = 200 : $status = 500;

             return [
                'templatePricesData' => $templatePricesData,
                'milestonedata' => $milestonedata,
                'status' => 200

            ];
        } catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function getSettlementDetails($id)
    {
        $settlement = DB::table('def_accounts_settlement')
            //   ->where('acs_status', '=',  1)
                ->where('acs_personid', '=',  $id)
                ->get();
        return $settlement;
    }

    public function getScholarshipDetails($perid, $enrid)
    {
        // raw
        $scholarship1 = DB::table('def_accounts_scholarship')
                          ->where('sch_status', '=',  1)
                          ->where('sch_personid', '=',  $perid)
                          ->where('sch_enrid', '=',  $enrid)
                          ->get();

        // joined
        $scholarship2 = DB::table('def_accounts_scholarship as sch')
        ->leftJoin('def_enrollment as enr', 'sch.sch_personid','=','enr.enr_personid') 
        ->leftJoin('def_employee as emp', 'sch.sch_addedby','=','emp.emp_id')
        ->select(
            'sch.*',
            'enr.*',
            \DB::raw('CONCAT_WS(" ", emp.emp_firstname, emp.emp_lastname) AS addedby_name')

        )
        ->where('sch.sch_status', '=',  1)
        ->where('sch.sch_personid', '=',  $perid)
        ->where('sch_enrid', '=',  $enrid)
        ->get();

         return [
                'raw' => $scholarship1,
                'joined' => $scholarship2,
                'status' => 200
            ];
    }

    public function addScholarshipDetails(Request $request)
    {
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');
        try{

            if($request->input('sch_mode') == 1){ // insert
                $query = DB::table('def_accounts_scholarship')
                ->insert([
                    'sch_value' => $request->input('sch_value'),
                    'sch_description' => $request->input('sch_description'),
                    'sch_type' => $request->input('sch_type'),
                    'sch_personid' => $request->input('sch_personid'),
                    'sch_addedby' => $request->input('user_id'),
                    'sch_acsid' => $request->input('sch_acsid'),
                    'sch_dateadded' => $date,
                ]);

            }else if($request->input('sch_mode') == 2){
                $query = DB::table('def_accounts_scholarship')
                ->where('sch_id','=', $request->input('sch_id'))
                ->update([
                    'sch_value' => $request->input('sch_value'),
                    'sch_description' => $request->input('sch_description'),
                    'sch_type' => $request->input('sch_type'),
                    'sch_personid' => $request->input('sch_personid'),
                    'sch_acsid' => $request->input('sch_acsid'),
                    'sch_updatedby' => $request->input('user_id'),
                    'sch_dateupdated' => $date,
                ]);
            }
            else{
                $query = DB::table('def_accounts_scholarship')
                ->where('sch_id','=', $request->input('sch_id'))
                ->delete();
            }

            return [
                'data' => $request,
                'status' => 200
            ];
        }catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function getOtherChargesDetails($perid, $enrid)
    {
        // raw
        $otherCharges1 = DB::table('def_accounts_other_charges')
                          ->where('oth_status', '=',  1)
                          ->where('oth_personid', '=',  $perid)
                          ->where('oth_enrid', '=',  $enrid)
                          ->get();

        // joined
        $otherCharges2 = DB::table('def_accounts_other_charges as oth')
        ->leftJoin('def_enrollment as enr', 'oth.oth_personid','=','enr.enr_personid') 
        ->leftJoin('def_employee as emp', 'oth.oth_addedby','=','emp.emp_id') 
        ->select(
            'oth.*',
            'enr.*',
            \DB::raw('CONCAT_WS(" ", emp.emp_firstname, emp.emp_lastname) AS addedby_name')
        )
        ->where('oth.oth_status', '=',  1)
        ->where('oth.oth_personid', '=',  $perid)
        ->where('oth.oth_enrid', '=',  $enrid)
        ->get();

         return [
                'raw' => $otherCharges1,
                'joined' => $otherCharges2,
                'status' => 200
            ];
    }

    public function addOtherChargesDetails(Request $request)
    {
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');
        try{

            if($request->input('oth_mode') == 1){ // insert
                $query = DB::table('def_accounts_other_charges')
                ->insert([
                    'oth_value' => $request->input('oth_value'),
                    'oth_description' => $request->input('oth_description'),
                    'oth_type' => $request->input('oth_type'),
                    'oth_personid' => $request->input('oth_personid'),
                    'oth_addedby' => $request->input('user_id'),
                    'oth_acsid' => $request->input('oth_acsid'),
                    'oth_dateadded' => $date,
                ]);

            }else if($request->input('oth_mode') == 2){
                $query = DB::table('def_accounts_other_charges')
                ->where('oth_id','=', $request->input('oth_id'))
                ->update([
                    'oth_value' => $request->input('oth_value'),
                    'oth_description' => $request->input('oth_description'),
                    'oth_type' => $request->input('oth_type'),
                    'oth_personid' => $request->input('oth_personid'),
                    'oth_acsid' => $request->input('oth_acsid'),
                    'oth_updatedby' => $request->input('user_id'),
                    'oth_dateupdated' => $date,
                ]);
            }
            else{
                $query = DB::table('def_accounts_other_charges')
                ->where('oth_id','=', $request->input('oth_id'))
                ->delete();
            }

            return [
                'data' => $request,
                'status' => 200
            ];
        }catch (Exception $ex) {
            return [
                'data' => 'No Data',
                'status' => 500
            ];
        }
    }

    public function studentAssessment(Request $request){
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');

        DB::beginTransaction();

        try {

            if ($request->input('mode') == 1) {

                switch($request->input('type')){
                    case 'misc':
                         $query = DB::table('def_accounts_student')
                            ->where('soa_id', '=', $request->input('soa_id'))
                            ->update([
                                'soa_quantity' => $request->input('soa_quantity'),
                                'soa_price' => $request->input('soa_price'),
                                'soa_updatedby' => $request->input('soa_user'),
                                'soa_dateupdated' => $date,
                            ]);
                        break;
                    case 'others-add':
                        $query = DB::table('def_accounts_other_charges')
                            ->where('oth_id','=', $request->input('oth_id'))
                            ->update([
                                'oth_value' => $request->input('oth_value'),
                                'oth_description' => $request->input('oth_description'),
                                'oth_type' => $request->input('oth_type'),
                                'oth_personid' => $request->input('oth_personid'),
                                'oth_acsid' => $request->input('oth_acsid'),
                                'oth_enrid' => $request->input('oth_enrid'),
                                'oth_updatedby' => $request->input('soa_user'),
                                'oth_dateupdated' => $date,
                            ]);
                        break;
                    case 'deduc-add':
                         $query = DB::table('def_accounts_student')
                            ->where('soa_id', '=', $request->input('soa_id'))
                            ->update([
                                'soa_desc' => $request->input('soa_desc'),
                                'soa_price' => $request->input('soa_price'),
                                'soa_updatedby' => $request->input('soa_user'),
                                'soa_dateupdated' => $date,
                            ]);
                        break;
                }
            }else if ($request->input('mode') == 2) {
                $randomizer = uniqid();
                $custid = 'custid-' .  $randomizer;

                switch($request->input('type')){
                    case 'misc-add':
                        $query = DB::table('def_accounts_student')
                            ->insert([
                                'soa_desc' => $request->input('soa_desc'),
                                'soa_itemid' => $request->input('soa_itemid'),
                                'soa_price' => $request->input('soa_price'),
                                'soa_quantity' => $request->input('soa_quantity'),
                                'soa_personid' => $request->input('soa_personid'),
                                'soa_enrid' => $request->input('soa_enrid'),
                                'soa_curriculum' => $request->input('soa_curriculum'),
                                'soa_quarter' => $request->input('soa_quarter'),
                                'soa_program' => $request->input('soa_program'),
                                'soa_course' => $request->input('soa_course'),
                                'soa_gradelvl' => $request->input('soa_gradelvl'),
                                'soa_section' => $request->input('soa_section'),
                                'soa_acsid' => $request->input('soa_acsid'),
                                'soa_actid' => $request->input('soa_actid'),
                                'soa_addedby' =>$request->input('soa_user'),
                                'soa_dateadded' =>$date,
                            ]);
                        break;
                    case 'others-add':
                        $query = DB::table('def_accounts_other_charges')
                            ->insert([
                                'oth_value' => $request->input('oth_value'),
                                'oth_description' => $request->input('oth_description'),
                                'oth_type' => $request->input('oth_type'),
                                'oth_personid' => $request->input('oth_personid'),
                                'oth_addedby' => $request->input('soa_user'),
                                'oth_acsid' => $request->input('oth_acsid'),
                                'oth_enrid' => $request->input('oth_enrid'),
                                'oth_dateadded' => $date,
                            ]);
                        break;
                    case 'deduc-add':
                        $query = DB::table('def_accounts_student')
                            ->insert([
                                'soa_desc' => $request->input('soa_desc'),
                                'soa_price' => $request->input('soa_price'),
                                'soa_itemid' => null,
                                'soa_custid' => $custid,
                                'soa_custype' => 4,
                                'soa_quantity' => 1,
                                'soa_personid' => $request->input('soa_personid'),
                                'soa_enrid' => $request->input('soa_enrid'),
                                'soa_curriculum' => $request->input('soa_curriculum'),
                                'soa_quarter' => $request->input('soa_quarter'),
                                'soa_program' => $request->input('soa_program'),
                                'soa_course' => $request->input('soa_course'),
                                'soa_gradelvl' => $request->input('soa_gradelvl'),
                                'soa_section' => $request->input('soa_section'),
                                'soa_acsid' => $request->input('soa_acsid'),
                                'soa_actid' => $request->input('soa_actid'),
                                'soa_addedby' =>$request->input('soa_user'),
                                'soa_dateadded' =>$date,
                            ]);
                        break;

                    case 'scho-add':
                        $query = DB::table('def_accounts_scholarship')
                            ->insert([
                                'sch_value' => $request->input('sch_value'),
                                'sch_description' => $request->input('sch_description'),
                                'sch_type' => $request->input('sch_type'),
                                'sch_personid' => $request->input('sch_personid'),
                                'sch_addedby' => $request->input('user_id'),
                                'sch_acsid' => $request->input('soa_user'),
                                'sch_enrid' => $request->input('sch_enrid'),
                                'sch_dateadded' => $date,
                            ]);
                        break;    
                }
                

            } 
            
            else {
                switch($request->input('type')){
                    case 'misc-add':
                        $query = DB::table('def_accounts_student')
                            ->where('soa_id', '=', $request->input('soa_id'))
                            ->delete();
                        break;
                    case 'others-add':
                        $query = DB::table('def_accounts_other_charges')
                            ->where('oth_id', '=', $request->input('oth_id'))
                            ->delete();
                        break;
                    case 'deduc-add':
                        $query = DB::table('def_accounts_student')
                            ->where('soa_id', '=', $request->input('soa_id'))
                            ->delete();
                        break;
                    case 'scho-add':
                        $query = DB::table('def_accounts_scholarship')
                            ->where('sch_id', '=', $request->input('sch_id'))
                            ->delete();
                        break;
                }
            }

            DB::commit();

            return [
                'data' => $request,
                'status' => 200
            ];

        } catch (\Throwable $e) {
            DB::rollBack();
            // throw $e; // or return an error response
            return [
                'data' => 'No Data',
                'status' => 500,
                'msg' => $e
            ];
        }   
    }

    public function studentAssessmentSOA(Request $request){
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');

        DB::beginTransaction();

        try {
            $query = DB::table('def_accounts_settlement')
            ->where('acs_id', '=', $request->input('acs_id'))
            ->where('acs_enrid', '=', $request->input('acs_enrid'))
            ->update([
                'acs_balance' => $request->input('final_bill'),
                'acs_forwarded' => $request->input('forwarded_balance'),
                'acs_assessedby' => $request->input('user'),
                'acs_dateassessed' => $date,
                'acs_assessed' => 1,
            ]); 
            
            DB::commit();

            return [
                'data' => $request->all(),
                'status' => 200
            ];

        } catch (\Throwable $e) {
            DB::rollBack();
            // throw $e; // or return an error response
            return [
                'data' => 'No Data',
                'status' => 500,
                'msg' => $e
            ];
        }   
    }
    
    public function studentAccountChecker(Request $params)
    {
        $settlement = DB::table('def_accounts_settlement as acs')
                ->leftJoin('def_employee as emp', 'acs.acs_assessedby','=','emp.emp_accid') 
                     ->select(
                            'acs.*',
                            'emp.emp_id',
                            \DB::raw("CONCAT_WS(' ', emp.emp_firstname,  emp.emp_lastname) AS assessedby_name")
                        )
                ->where('acs.acs_personid', '=',  $params->acs_personid)
                ->where('acs.acs_enrid', '=',  $params->acs_enrid)
                ->get();
        return $settlement;
    }

    public function renderItemRequest(Request $request){
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');

        
        $check = DB::table('def_accounts_request')
        ->where('acr_id','=', $request['acr_id'])
        ->first();

        if($check->acr_rendered != $request['acr_rendered']){
            return [
                'data' => $request->all(),
                'status' => 400 // cannot render if already rendered
            ];
        }else{
            try {
                DB::beginTransaction();

                $query = DB::table('def_accounts_request')
                ->where('acr_id', '=', $request->input('acr_id'))
                ->update([
                    'acr_rendered' => 1,
                    'acr_daterendered' => $date,
                    'acr_renderedby' => $request->input('acr_renderedby'),
                ]); 
                
                DB::commit();

                return [
                    'data' => $request->all(),
                    'status' => 200
                ];

            } catch (\Throwable $e) {
                DB::rollBack();
                // throw $e; // or return an error response
                return [
                    'data' => 'No Data',
                    'status' => 500,
                    'msg' => $e
                ];
            }
        }
    }
    public function getAdvanceDeposit(Request $params)
    {
        $settlement = DB::table('def_accounts_advance_deposit as acs')
                ->leftJoin('def_employee as emp1', 'acs.depadv_addedby','=','emp1.emp_accid') 
                ->leftJoin('def_employee as emp2', 'acs.depadv_updatedby','=','emp2.emp_accid') 
                     ->select(
                            'acs.*',
                            \DB::raw("CONCAT_WS(' ', emp1.emp_firstname,  emp1.emp_lastname) AS addedby_name"),
                            \DB::raw("CONCAT_WS(' ', emp2.emp_firstname,  emp2.emp_lastname) AS updatedby_name")
                        )
                ->get();
        return $settlement;
    }

    public function editAdvanceDeposit(Request $request){
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');
        
        // $check = DB::table('def_accounts_request')
        // ->where('acr_id','=', $request['acr_id'])
        // ->first();

        // if($check->acr_rendered != $request['acr_rendered']){
        //     return [
        //         'data' => $request->all(),
        //         'status' => 400 // cannot render if already rendered
        //     ];
        // }else{
            try {
                DB::beginTransaction();

                if($request->input('depadv_mode') == 2){
                    $query = DB::table('def_accounts_advance_deposit')
                    ->where('depadv_id', '=', $request->input('depadv_id'))
                    ->update([
                        'depadv_amount' => $request->input('depadv_amount'),
                        'depadv_updatedby' => $request->input('depadv_user'),
                        'depadv_dateupdated' => $date,
                    ]);     
                }elseif ($request->input('depadv_mode') == 3){
                    $query = DB::table('def_accounts_advance_deposit')
                    ->where('depadv_id', '=', $request->input('depadv_id'))
                    ->delete(); 
                }else{
                    $query = DB::table('def_accounts_advance_deposit')
                    ->where('acr_id', '=', $request->input('acr_id'))
                    ->insert([
                        'depadv_amount' => $request->input('depadv_amount'),
                        'depadv_personid' => $request->input('depadv_personid'),
                        'depadv_enrid' => null,
                        'depadv_acsid' => null,
                        'depadv_addedby' => $request->input('depadv_user'),
                        'depadv_dateadded' => $date,
                    ]); 
                }
                
                DB::commit();

                return [
                    'data' => $request->all(),
                    'status' => 200
                ];

            } catch (\Throwable $e) {
                DB::rollBack();
                // throw $e; // or return an error response
                return [
                    'data' => 'No Data',
                    'status' => 500,
                    'msg' => $e
                ];
            }
        // }
       
    }
}
