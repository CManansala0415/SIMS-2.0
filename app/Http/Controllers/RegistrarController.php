<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
Use DateTime;
use Exception;

class RegistrarController extends Controller
{
    public function getPerson($id)
    {
        $applicant = DB::table('def_person')
                          ->where('per_id', '=',  $id)
                          ->where('per_status', '=',  1)
                          ->first();
        return $applicant;
    }

    public function getFamily($id, $mode)
    {
        if($mode == 1){
            $family = DB::table('def_person_family')
                          ->where('fam_personid', '=', $id)
                          ->where('fam_status', '=',  1)
                          ->get();
            return $family;
        }else{
            $family = DB::table('def_person_family')
                    ->where('fam_personid', '=',  $id)
                    ->where('fam_guardian', '=',  1)
                    ->where('fam_status', '=',  1)
                    ->get();
            return $family;
        }
        
    }

    public function getAttainment($id)
    {
        $attainment = DB::table('def_person_attainment')
                          ->where('pered_personid', '=', $id)
                          ->where('pered_status', '=',  1)
                          ->get();
        return $attainment;
    }

    public function getAward($id)
    {
        $award = DB::table('def_person_award')
                          ->where('awr_personid', '=', $id)
                          ->where('awr_status', '=',  1)
                          ->get();
        return $award;
    }

    public function getApplicant($limit, $offset, $fname, $mname, $lname, $mode)
    {   // 1 means general viewing page
        if($mode == 1 && $fname == 404 && $mname == 404 && $lname == 404){
            $applicant = DB::table('def_person')->orderBy('per_id','DESC')
                        ->where('per_status', '=',  1)
                        ->limit($limit)->offset($offset)
                        ->get();
            $count =  DB::table('def_person')->orderBy('per_id','DESC')
                        ->where('per_status', '=',  1)
                        // ->limit($limit)->offset($offset)
                        ->count();       
            return $data = [
                'data' => $applicant,
                'count' => $count,
            ];

        }
        // 2 means special search single textbox search
        elseif ($mode == 2){
            if ($fname==404) $fname = '';
            $applicant = DB::table('def_person')->orderBy('per_id','DESC')
                        ->where('per_status', '=',  1)
                        ->where(function($query) use ($fname) {
                            $query->orWhere('per_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('per_middlename', 'like',  '%' . $fname .'%')
                            ->orWhere('per_lastname', 'like',  '%' . $fname .'%');
                        })
                        ->get();
            $count =  DB::table('def_person')->orderBy('per_id','DESC')
                        ->where('per_status', '=',  1)
                        ->where(function($query) use ($fname) {
                            $query->orWhere('per_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('per_middlename', 'like',  '%' . $fname .'%')
                            ->orWhere('per_lastname', 'like',  '%' . $fname .'%');
                        })
                        // ->limit($limit)->offset($offset)
                        ->count();      
        }
        // 3 for QR search
        elseif ($mode == 3){
            $applicant = DB::table('def_person')->orderBy('per_id','DESC')
                        ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                        ->where('def_student_identification.ident_identification', '=',  $fname)
                        ->where('def_person.per_status', '=',  1)
                        ->get();
            $count = DB::table('def_person')->orderBy('per_id','DESC')
                        ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                        ->where('def_student_identification.ident_identification', '=',  $fname)
                        ->where('def_person.per_status', '=',  1)
                        ->count();
        }
        //custom search with fname mname and lname
        else{

            $applicant = DB::table('def_person')->orderBy('per_id','DESC')
                        ->where('per_status', '=',  1)
                        ->where(function($query) use ($fname,$mname,$lname) {
                            $query->orWhere('per_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('per_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('per_lastname', 'like',  '%' . $lname .'%');
                        })
                        ->limit($limit)->offset($offset)
                        ->get();
            $count =  DB::table('def_person')->orderBy('per_id','DESC')
                        ->where('per_status', '=',  1)
                        ->where(function($query) use ($fname,$mname,$lname) {
                            $query->orWhere('per_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('per_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('per_lastname', 'like',  '%' . $lname .'%');
                        })
                        // ->limit($limit)->offset($offset)
                        ->count();             
        }

        return $data = [
            'data' => $applicant,
            'count' => $count,
        ];
        
    }

    public function addApplicant(Request $request, $type)
    {
        switch($type){
            case 1:
                $format1 = substr($request->input('per_firstname'), 0, 2);
                $format2 = substr($request->input('per_middlename'), 0, 2);
                $format3 = substr($request->input('per_lastname'), 0, 2);

                $randomizer = uniqid();

                $famid = 'fam-' .strtoupper($format1) . strtoupper($format2) . strtoupper($format3) . '-' .  $randomizer;
                $awrid = 'awr-' .strtoupper($format1) . strtoupper($format2) . strtoupper($format3) . '-' .  $randomizer;
                $attid = 'att-' .strtoupper($format1) . strtoupper($format2) . strtoupper($format3) . '-' .  $randomizer;
                $perid = 'per-' .strtoupper($format1) . strtoupper($format2) . strtoupper($format3) . '-' .  $randomizer;

                try{
                    //date time saving last to fix naten
                    date_default_timezone_set('Asia/Manila');
                    $date = date('Y-m-d H:i:s');
                    $primary = DB::table('def_person')->insert([
                        'per_firstname' => $request->input('per_firstname'),
                        'per_middlename' => $request->input('per_middlename'),
                        'per_lastname' => $request->input('per_lastname'),
                        'per_suffixname' => $request->input('per_suffixname'),
                        'per_birthday' => $request->input('per_birthday'),
                        'per_birth_country' => $request->input('per_birth_country'),
                        'per_birth_province' => $request->input('per_birth_province'),
                        'per_birth_city' => $request->input('per_birth_city'),
                        'per_birth_zipcode' => $request->input('per_birth_zipcode'),
                        'per_gender' => $request->input('per_gender'),
                        'per_civilstatus' => $request->input('per_civilstatus'),
                        'per_nationality' => $request->input('per_nationality'),
                        'per_contact' => $request->input('per_contact'),
                        'per_email' => $request->input('per_email'),
                        'per_curr_home' => $request->input('per_curr_home'),
                        'per_curr_region' => $request->input('per_curr_region'),
                        'per_curr_province' => $request->input('per_curr_province'),
                        'per_curr_city' => $request->input('per_curr_city'),
                        'per_curr_barangay' => $request->input('per_curr_barangay'),
                        'per_curr_zipcode' => $request->input('per_curr_zipcode'),
                        'per_perm_home' => $request->input('per_perm_home'),
                        'per_perm_region' => $request->input('per_perm_region'),
                        'per_perm_province' => $request->input('per_perm_province'),
                        'per_perm_city' => $request->input('per_perm_city'),
                        'per_perm_barangay' => $request->input('per_perm_barangay'),
                        'per_perm_zipcode' => $request->input('per_perm_zipcode'),
                        'per_educid' => $awrid,
                        'per_famid' => $famid,
                        'per_attainmentid' => $attid,
                        'per_personid' => $perid,
                        'per_regtype' => $request->input('per_regtype'),
                        'per_dateapplied' =>$date,
                        'per_user' =>$request->input('per_user'),
                        
                    ]);

                    return $data = [
                        'fam_id' => $famid,
                        'educ_id' => $awrid,
                        'att_id' => $attid,
                        'status' => 204,
                    ];
                }
                catch (Exception $ex) {
                    return $data = [
                        'status' => 500,
                    ];
                }

                
            break;
            case 2:
                // $data = $request->all();
                // foreach ($data as $key => $value) {
                    try{
                        if(empty($request->input('fam_id'))){
                            $primary = DB::table('def_person_family')->insert([
                                'fam_personid' => $request->input('fam_personid'),
                                'fam_firstname' => $request->input('fam_firstname'),
                                'fam_middlename' => $request->input('fam_middlename'),
                                'fam_lastname' => $request->input('fam_lastname'),
                                'fam_suffixname' => $request->input('fam_suffixname'),
                                'fam_relationship' => $request->input('fam_relationship'),
                                'fam_contact' => $request->input('fam_contact'),
                                'fam_email' => $request->input('fam_email'),
                                'fam_user' => $request->input('fam_user'),
                                'fam_guardian' => $request->input('fam_guardian'),
                            ]);
                        }
                        return $data = [
                            'data' => $request,
                            'status' => 200,
                        ];
                    }
                    catch (Exception $ex) {
                        return $data = [
                            'status' => 500,
                        ];
                    }
                // }
               
            break;
            case 3:
                // $data = $request->all();
                // foreach ($data as $key => $value) {
                    try{
                        if(empty($request->input('awr_id'))){
                            $primary = DB::table('def_person_award')->insert([
                                'awr_personid' => $request->input('awr_personid'),
                                'awr_desc' => $request->input('awr_desc'),
                                'awr_year' => $request->input('awr_year'),
                                'awr_user' => $request->input('awr_user'),
                            ]);
                        }
                        return $data = [
                            'data' => $request,
                            'status' => 200,
                        ];
                    }
                    catch (Exception $ex) {
                        return $data = [
                            'status' => 500,
                        ];
                    }
                // }
               
            break;
            case 4:
                // $data = $request->all();
                // foreach ($data as $key => $value) {
                    try{
                        if(empty($request->input('pered_id'))){
                            $primary = DB::table('def_person_attainment')->insert([
                                'pered_personid' => $request->input('pered_personid'),
                                'pered_school' => $request->input('pered_school'),
                                'pered_from' => $request->input('pered_from'),
                                'pered_to' => $request->input('pered_to'),
                                'pered_user' => $request->input('pered_user'),
                            ]);
                        }
                        return $data = [
                            'data' => $request,
                            'status' => 200,
                        ];
                    }
                    catch (Exception $ex) {
                        return $data = [
                            'status' => 500,
                        ];
                    }
                // }
                
            break;
        }
    }
    public function updateApplicant(Request $req)
    {
        try{
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');
            $s1 = DB::table('def_person')
                ->where('per_id','=', $req['per_id'])
                ->update([
                    "per_id" => $req['per_id'],
                    "per_firstname" => $req['per_firstname'],
                    "per_middlename" => $req['per_middlename'],
                    "per_lastname" => $req['per_lastname'],
                    "per_suffixname" => $req['per_suffixname'],
                    "per_birthday" => $req['per_birthday'],
                    "per_birth_country" => $req['per_birth_country'],
                    "per_birth_province" => $req['per_birth_province'],
                    "per_birth_city" => $req['per_birth_city'],
                    "per_birth_zipcode" => $req['per_birth_zipcode'],
                    "per_gender" => $req['per_gender'],
                    "per_civilstatus" => $req['per_civilstatus'],
                    "per_nationality" => $req['per_nationality'],
                    "per_contact" => $req['per_contact'],
                    "per_email" => $req['per_email'],
                    "per_curr_home" => $req['per_curr_home'],
                    "per_curr_country" => $req['per_curr_country'],
                    "per_curr_region" => $req['per_curr_region'],
                    "per_curr_province" => $req['per_curr_province'],
                    "per_curr_city" => $req['per_curr_city'],
                    "per_curr_barangay" => $req['per_curr_barangay'],
                    "per_curr_zipcode" => $req['per_curr_zipcode'],
                    "per_perm_home" => $req['per_perm_home'],
                    "per_perm_country" => $req['per_perm_country'],
                    "per_perm_region" => $req['per_perm_region'],
                    "per_perm_province" => $req['per_perm_province'],
                    "per_perm_city" => $req['per_perm_city'],
                    "per_perm_barangay" => $req['per_perm_barangay'],
                    "per_perm_zipcode" => $req['per_perm_zipcode'],
                    "per_regtype" => $req['per_regtype'],
                    "per_updatedby" =>$req['per_user'],
                    "per_dateupdated" => $date,
                ]);
            
            return $data = [
                'status' => 204,
            ];

            

        }
        catch (Exception $ex) {
            return $data = [
                'status' => 500,
            ];
        }
        
       
    }

    public function updatePersonDetails(Request $req, $type)
    {
        switch($type){
            case 1:
                $this->addApplicant($req, 2);
            break;
            case 2:
                $this->addApplicant($req, 3);
            break;
            case 3:
                $this->addApplicant($req, 4);
            break;
        }
 
    }

    public function deleteFamAwrAtt(Request $req, $type){
        try{
            switch($type){
                case 1:
                    $s1 = DB::table('def_person_family')
                        ->where('fam_id','=', $req['id'])
                        ->delete();
                    return $data = [
                        'status' => 204,
                    ];
                break;
                case 2:
                    $s1 = DB::table('def_person_award')
                        ->where('awr_id','=', $req['id'])
                        ->delete();
                    
                    return $data = [
                        'status' => 204,
                    ];
                break;
                case 3:
                    $s1 = DB::table('def_person_attainment')
                        ->where('pered_id','=', $req['id'])
                        ->delete();
                    return $data = [
                        'status' => 204,
                    ];
                break;
            }
        }
        catch (Exception $ex) {
            return $data = [
                'status' => 500,
            ];
        }
    }

    public function deleteApplicant(Request $req)
    {
        try{

            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');

            $s1 = DB::table('def_person')
                ->where('per_id','=', $req['per_id'])
                ->update([
                    "per_status" => 0,
                    "per_updatedby" => $req['per_updatedby'],
                    "per_dateupdated" => $date,
                ]);
            $s2 = DB::table('def_person_family')
                ->where('fam_personid','=', $req['per_id'])
                ->update([
                    "fam_status" => 0,
                ]);
            $s3 = DB::table('def_person_award')
                ->where('awr_personid','=', $req['per_id'])
                ->update([
                    "awr_status" => 0,
                ]);
            $s4 = DB::table('def_person_attainment')
                ->where('att_personid','=', $req['per_id'])
                ->update([
                    "att_status" => 0,
                ]);
            
            return $data = [
                'status' => 204,
            ];
        }
        catch (Exception $ex) {
            return $data = [
                'status' => 500,
            ];
        }
        
       
    }

    public function getEnrollment($id)
    {
       
        // $enrollment = DB::table('def_enrollment')
        // ->where('enr_personid', '=' , $id)->get();
        // // ->first();
        // return $enrollment; 

        $enrollment = DB::table('def_enrollment')
            ->leftJoin('def_gradelvl', 'def_enrollment.enr_gradelvl', '=', 'def_gradelvl.grad_id') 
            ->leftJoin('sett_quarter', 'def_enrollment.enr_quarter', '=', 'sett_quarter.quar_id') 
            ->leftJoin('def_program', 'def_enrollment.enr_course', '=', 'def_program.prog_id') 
            ->leftJoin('def_curriculum', 'def_enrollment.enr_curriculum', '=', 'def_curriculum.curr_id') 
            ->leftJoin('def_section', 'def_enrollment.enr_section', '=', 'def_section.sec_id') 
            ->leftJoin('def_student_identification', 'def_enrollment.enr_personid', '=', 'def_student_identification.ident_personid') 
            ->leftJoin('def_accounts_settlement', 'def_enrollment.enr_id', '=', 'def_accounts_settlement.acs_enrid') 

            ->select(  
                'def_enrollment.*',
                'def_accounts_settlement.*',
                'def_student_identification.*',
                'def_gradelvl.*',
                'def_program.*',
                'def_curriculum.*',
                'def_section.*',
                'sett_quarter.*',
            )
            ->orderBy('def_enrollment.enr_dateenrolled','DESC')
            ->where('def_enrollment.enr_personid', '=' , $id)
            ->where('def_enrollment.enr_status', '=' , 1)
            // ->where('def_accounts_settlement.acs_status', '=' , 1)
            ->get();
        return $enrollment; 
       
    }

    public function enrollApplicant(Request $request)
    {
       try{
            // $finance = new FinanceController();
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');
            
            DB::beginTransaction();
            $primary = DB::table('def_enrollment')->insert([
                'enr_enrby' => $request->input('userid'),
                'enr_personid' => $request->input('personid'),
                'enr_gradelvl' => $request->input('gradelvl'),
                'enr_program' => $request->input('program'),
                'enr_quarter' => $request->input('quarter'),
                'enr_course' => $request->input('course'),
                'enr_lrn' => $request->input('lrn'),
                'enr_dateenrolled' => $date
            ]);

            if($primary){
                $enr = DB::table('def_enrollment')
                ->where('enr_personid', '=' ,  $request->input('personid'))
                ->where('enr_status', '=' ,  1)
                ->first();

                // $data = $finance->getChargesTemplateHeader(
                //     $enr->enr_curriculum ?: 0,
                //     $enr->enr_quarter ?: 0,
                //     $enr->enr_program ?: 0,
                //     $enr->enr_course ?: 0,
                //     $enr->enr_gradelvl ?: 0,
                //     $enr->enr_section ?: 0
                // );
                // return $data;

                
                // $randomizer = uniqid();
                $randomizer = date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

                $accheader = 'ACC-'.$request->input('personid').'-' . $randomizer;

                $primary = DB::table('def_accounts_settlement')->insert([
                    'acs_personid' => $request->input('personid'),
                    'acs_accheader' => $accheader,
                    'acs_enrid' => $enr->enr_id,
                    'acs_dateadded' => $date,
                ]);
            }

            DB::commit();
            return 204;
        }
        catch (Exception $ex) {
            DB::rollback();
            return 500;
        }
    }

    public function getStudent($limit, $offset, $search)
    {
        if($search==204){

            if($limit == 0 && $offset == 0){
                $student = DB::table('def_enrollment')
                ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                ->select(  
                    'def_enrollment.*',
                    'def_person.*',
                )->orderBy('def_person.per_id','DESC')
                ->where('def_enrollment.enr_status', '=' , 1)
                ->get();
            }else{
                $student = DB::table('def_enrollment')
                ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                ->select(  
                    'def_enrollment.*',
                    'def_person.*',
                )->orderBy('def_person.per_id','DESC')
                ->where('def_enrollment.enr_status', '=' , 1)
                ->limit($limit)
                ->offset($offset)
                ->get();
            }
           
            $count = DB::table('def_enrollment')
            ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
            ->select(  
                'def_enrollment.*',
                'def_person.*',
            )->where('def_enrollment.enr_status', '=' , 1)
            ->count();
        }
        else if ($search != 204 && ($limit == 1 && $offset == 1)){
            $student = DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                        )->orderBy('def_person.per_id','DESC')
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        ->where(function($query) use ($search) {
                            $query->where('per_firstname', 'like',  '%' . $search .'%')
                            ->orWhere('per_middlename', 'like',  '%' . $search .'%')
                            ->orWhere('per_lastname', 'like',  '%' . $search .'%')
                            ->orWhere('per_suffixname', 'like',  '%' . $search .'%')
                            ->orWhere('per_dateapplied', 'like',  '%' . $search .'%');
                        })
                        ->get();
            $count =  DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                        )->orderBy('def_person.per_id','DESC')
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        ->where(function($query) use ($search) {
                            $query->where('per_firstname', 'like',  '%' . $search .'%')
                            ->orWhere('per_middlename', 'like',  '%' . $search .'%')
                            ->orWhere('per_lastname', 'like',  '%' . $search .'%')
                            ->orWhere('per_suffixname', 'like',  '%' . $search .'%')
                            ->orWhere('per_dateapplied', 'like',  '%' . $search .'%');
                        })
                        ->count();       
        }
        else{
             $student = DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                        )->orderBy('def_person.per_id','DESC')
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        ->where(function($query) use ($search) {
                            $query->where('per_firstname', 'like',  '%' . $search .'%')
                            ->orWhere('per_middlename', 'like',  '%' . $search .'%')
                            ->orWhere('per_lastname', 'like',  '%' . $search .'%')
                            ->orWhere('per_suffixname', 'like',  '%' . $search .'%')
                            ->orWhere('per_dateapplied', 'like',  '%' . $search .'%');
                        })
                        ->limit($limit)->offset($offset)
                        ->get();
            $count =  DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                        )->orderBy('def_person.per_id','DESC')
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        ->where(function($query) use ($search) {
                            $query->where('per_firstname', 'like',  '%' . $search .'%')
                            ->orWhere('per_middlename', 'like',  '%' . $search .'%')
                            ->orWhere('per_lastname', 'like',  '%' . $search .'%')
                            ->orWhere('per_suffixname', 'like',  '%' . $search .'%')
                            ->orWhere('per_dateapplied', 'like',  '%' . $search .'%');
                        })
                        // ->limit($limit)->offset($offset)
                        ->count();       
        }

        return $data = [
            'data' => $student,
            'count' => $count,
        ];
    }

    public function getStudentIdDetails($enrid){
        $student = DB::table('def_enrollment')
                ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                ->leftJoin('sett_ph_country', 'def_person.per_curr_country', '=', 'sett_ph_country.countryCode') 
                ->leftJoin('sett_ph_province', 'def_person.per_curr_province', '=', 'sett_ph_province.provCode') 
                ->leftJoin('sett_ph_city', 'def_person.per_curr_city', '=', 'sett_ph_city.citymunCode') 
                ->leftJoin('sett_ph_barangay', 'def_person.per_curr_barangay', '=', 'sett_ph_barangay.brgyCode') 

                ->leftJoin('def_gradelvl', 'def_enrollment.enr_gradelvl', '=', 'def_gradelvl.grad_id') 
                ->leftJoin('sett_degree_types', 'def_enrollment.enr_program', '=', 'sett_degree_types.dtype_id') 
                ->leftJoin('def_program', 'def_enrollment.enr_course', '=', 'def_program.prog_id') 
                ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                ->select(  
                    'def_enrollment.*',
                    'def_person.*',
                    'sett_ph_country.name as countryName',
                    'sett_ph_province.provDesc',
                    'sett_ph_city.citymunDesc',
                    'sett_ph_barangay.brgyDesc',
                    'def_gradelvl.grad_name as gradelvl',
                    'sett_degree_types.dtype_desc as program',
                    'def_program.prog_name as course',
                    'def_student_identification.ident_identification as studentid',
                )
                ->orderBy('def_enrollment.enr_course')
                ->orderByDesc('def_enrollment.enr_dateenrolled')
                ->where('def_enrollment.enr_id', '=' , $enrid)
                ->where('def_enrollment.enr_status', '=' , 1)
                ->get();

        return $student;
    } 

    public function getStudentFiltering($limit, $offset, $fname, $mname, $lname, $program, $gradelvl, $course, $mode)
    {   
        // kapag newly refresh no params for search
        if(($fname == 404)&&($mname == 404)&&($lname == 404)&&($program == 0)&&($gradelvl == 0)&&($course == 0)&&($mode==1)){

            if($limit == 0 && $offset == 0){
                // $student = DB::table('def_enrollment')
                // ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id')
                // ->leftJoin('sett_ph_country as currcountry', 'def_person.per_curr_country', '=', 'currcountry.countryCode') 
                // ->leftJoin('sett_ph_province as currprovince', 'def_person.per_curr_province', '=', 'currprovince.provCode') 
                // ->leftJoin('sett_ph_city as currcity', 'def_person.per_curr_city', '=', 'currcity.citymunCode') 
                // ->leftJoin('sett_ph_barangay as currbarangay', 'def_person.per_curr_barangay', '=', 'currbarangay.brgyCode') 

                // ->leftJoin('sett_ph_country as permcountry', 'def_person.per_perm_country', '=', 'permcountry.countryCode') 
                // ->leftJoin('sett_ph_province as permprovince', 'def_person.per_perm_province', '=', 'permprovince.provCode') 
                // ->leftJoin('sett_ph_city as permcity', 'def_person.per_perm_city', '=', 'permcity.citymunCode') 
                // ->leftJoin('sett_ph_barangay as permbarangay', 'def_person.per_perm_barangay', '=', 'permbarangay.brgyCode') 

                // ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                // ->select(  
                //     'def_enrollment.*',
                //     'def_person.*',
                //     'def_student_identification.ident_identification as studentid',
                //     'currcountry.name as currcountryname',
                //     'currprovince.provDesc as currprovincename',
                //     'currcity.citymunDesc as currcityname',
                //     'currbarangay.brgyDesc as currbarangayname',

                //     'permcountry.name as permcountryname',
                //     'permprovince.provDesc as permprovincename',
                //     'permcity.citymunDesc as permcityname',
                //     'permbarangay.brgyDesc as permbarangayname',
                // )
                // ->orderBy('def_enrollment.enr_course')
                // ->orderByDesc('def_enrollment.enr_dateenrolled')
                // ->where('def_enrollment.enr_status', '=' , 1)
                // ->get();

                $demograph = new DefaultsController();
                $demographData = $demograph->getDemograph();
                $barangayData = $demograph->getAllBarangay();
                // $def_person = DB::table('def_person')->get();

                $def_person = DB::table('def_enrollment')
                ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                ->select(  
                    'def_enrollment.*',
                    'def_person.*',
                    'def_student_identification.ident_identification as studentid',
                )
                ->orderBy('def_enrollment.enr_dateenrolled')
                ->orderByDesc('def_enrollment.enr_dateenrolled')
                ->where('def_enrollment.enr_status', '=' , 1)
                ->get();

                // 1. Key everything by their UNIQUE geographic code for instant direct lookup
                $countries = collect($demographData['country'])->keyBy('countryID'); 
                $regions   = collect($demographData['region'])->keyBy('regCode'); 
                $provinces = collect($demographData['province'])->keyBy('provCode'); // Key by its own unique code
                $cities    = collect($demographData['city'])->keyBy('citymunCode');   // Key by its own unique code
                $barangays = $barangayData;    // Key by its own unique code
                // $barangays = collect($demographData['barangay'])->keyBy('brgyCode');    // Key by its own unique code

                // 2. Map the person data (Added $regions to the use statement)
                $student = collect($def_person)->map(function ($person) use ($countries, $regions, $provinces, $cities, $barangays) {
                    
                    // Birth Address Lookups
                    $person->per_birth_country  = $countries->get($person->per_birth_country)->name ?? null;
                    $person->per_birth_province = $provinces->get($person->per_birth_province)->provDesc ?? null;
                    $person->per_birth_city     = $cities->get($person->per_birth_city)->citymunDesc ?? null;

                    // Current Address Lookups
                    $person->per_curr_country  = $countries->get($person->per_curr_country)->name ?? null;
                    $person->per_curr_region   = $regions->get($person->per_curr_region)->regDesc ?? null;
                    $person->per_curr_province = $provinces->get($person->per_curr_province)->provDesc ?? null;
                    $person->per_curr_city     = $cities->get($person->per_curr_city)->citymunDesc ?? null;
                    $person->per_curr_barangay = $barangays->get($person->per_curr_barangay)->brgyDesc ?? null;

                    // Permanent Address Lookups
                    $person->per_perm_country  = $countries->get($person->per_perm_country)->name ?? null;
                    $person->per_perm_region   = $regions->get($person->per_perm_region)->regDesc ?? null;
                    $person->per_perm_province = $provinces->get($person->per_perm_province)->provDesc ?? null;
                    $person->per_perm_city     = $cities->get($person->per_perm_city)->citymunDesc ?? null;
                    $person->per_perm_barangay = $barangays->get($person->per_perm_barangay)->brgyDesc ?? null;

                    // Create a complete, clean address string (Fixed duplicate province typo)
                    $addressParts = array_filter([
                        $person->per_curr_barangay,
                        $person->per_curr_city,
                        $person->per_curr_province,
                        $person->per_curr_region,
                        $person->per_curr_country
                    ]);
                    
                    $person->full_address = implode(', ', $addressParts);
                    return $person;
                })->all();
                
            }else{
                // $student = DB::table('def_enrollment')
                // ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                // ->leftJoin('sett_ph_country as currcountry', 'def_person.per_curr_country', '=', 'currcountry.countryCode') 
                // ->leftJoin('sett_ph_province as currprovince', 'def_person.per_curr_province', '=', 'currprovince.provCode') 
                // ->leftJoin('sett_ph_city as currcity', 'def_person.per_curr_city', '=', 'currcity.citymunCode') 
                // ->leftJoin('sett_ph_barangay as currbarangay', 'def_person.per_curr_barangay', '=', 'currbarangay.brgyCode') 

                // ->leftJoin('sett_ph_country as permcountry', 'def_person.per_perm_country', '=', 'permcountry.countryCode') 
                // ->leftJoin('sett_ph_province as permprovince', 'def_person.per_perm_province', '=', 'permprovince.provCode') 
                // ->leftJoin('sett_ph_city as permcity', 'def_person.per_perm_city', '=', 'permcity.citymunCode') 
                // ->leftJoin('sett_ph_barangay as permbarangay', 'def_person.per_perm_barangay', '=', 'permbarangay.brgyCode')
                // ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                // ->select(  
                //     'def_enrollment.*',
                //     'def_person.*',
                //     'def_student_identification.ident_identification as studentid',
                //     'currcountry.name as currcountryname',
                //     'currprovince.provDesc as currprovincename',
                //     'currcity.citymunDesc as currcityname',
                //     'currbarangay.brgyDesc as currbarangayname',

                //     'permcountry.name as permcountryname',
                //     'permprovince.provDesc as permprovincename',
                //     'permcity.citymunDesc as permcityname',
                //     'permbarangay.brgyDesc as permbarangayname',
                // )
                // ->orderBy('def_enrollment.enr_dateenrolled')
                // ->orderByDesc('def_enrollment.enr_dateenrolled')
                // ->where('def_enrollment.enr_status', '=' , 1)
                // ->limit($limit)
                // ->offset($offset)
                // ->get();

                $demograph = new DefaultsController();
                $demographData = $demograph->getDemograph();
                $barangayData = $demograph->getAllBarangay();
                // $def_person = DB::table('def_person')->get();

                $def_person = DB::table('def_enrollment')
                ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                ->select(  
                    'def_enrollment.*',
                    'def_person.*',
                    'def_student_identification.ident_identification as studentid',
                )
                ->orderBy('def_enrollment.enr_dateenrolled')
                ->orderByDesc('def_enrollment.enr_dateenrolled')
                ->where('def_enrollment.enr_status', '=' , 1)
                ->limit($limit)
                ->offset($offset)
                ->get();

                // 1. Key everything by their UNIQUE geographic code for instant direct lookup
                $countries = collect($demographData['country'])->keyBy('countryID'); 
                $regions   = collect($demographData['region'])->keyBy('regCode'); 
                $provinces = collect($demographData['province'])->keyBy('provCode'); // Key by its own unique code
                $cities    = collect($demographData['city'])->keyBy('citymunCode');   // Key by its own unique code
                $barangays = $barangayData;    // Key by its own unique code
                // $barangays = collect($demographData['barangay'])->keyBy('brgyCode');    // Key by its own unique code

                // 2. Map the person data (Added $regions to the use statement)
                $student = collect($def_person)->map(function ($person) use ($countries, $regions, $provinces, $cities, $barangays) {
                    
                    // Birth Address Lookups
                    $person->per_birth_country  = $countries->get($person->per_birth_country)->name ?? null;
                    $person->per_birth_province = $provinces->get($person->per_birth_province)->provDesc ?? null;
                    $person->per_birth_city     = $cities->get($person->per_birth_city)->citymunDesc ?? null;

                    // Current Address Lookups
                    $person->per_curr_country  = $countries->get($person->per_curr_country)->name ?? null;
                    $person->per_curr_region   = $regions->get($person->per_curr_region)->regDesc ?? null;
                    $person->per_curr_province = $provinces->get($person->per_curr_province)->provDesc ?? null;
                    $person->per_curr_city     = $cities->get($person->per_curr_city)->citymunDesc ?? null;
                    $person->per_curr_barangay = $barangays->get($person->per_curr_barangay)->brgyDesc ?? null;

                    // Permanent Address Lookups
                    $person->per_perm_country  = $countries->get($person->per_perm_country)->name ?? null;
                    $person->per_perm_region   = $regions->get($person->per_perm_region)->regDesc ?? null;
                    $person->per_perm_province = $provinces->get($person->per_perm_province)->provDesc ?? null;
                    $person->per_perm_city     = $cities->get($person->per_perm_city)->citymunDesc ?? null;
                    $person->per_perm_barangay = $barangays->get($person->per_perm_barangay)->brgyDesc ?? null;

                    // Create a complete, clean address string (Fixed duplicate province typo)
                    $addressParts = array_filter([
                        $person->per_curr_barangay,
                        $person->per_curr_city,
                        $person->per_curr_province,
                        $person->per_curr_region,
                        $person->per_curr_country
                    ]);
                    
                    $person->full_address = implode(', ', $addressParts);
                    return $person;
                })->all();
            }
           
            $count = DB::table('def_enrollment')
            ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
            ->select(  
                'def_enrollment.*',
                'def_person.*',
            )                        
            ->orderBy('def_enrollment.enr_course')
            ->orderByDesc('def_enrollment.enr_dateenrolled')
            ->where('def_enrollment.enr_status', '=' , 1)
            ->count();
        }
        // kapag may params for search
        // ($fname != 404)||($mname != 404)||($lname != 404) && ($limit == 1 && $offset == 1)
        else if (($fname == 404)&&($mname == 404)&&($lname == 404)&&($mode==1)){
            // $student = DB::table('def_enrollment')
            //             ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id')
            //             ->leftJoin('sett_ph_country as currcountry', 'def_person.per_curr_country', '=', 'currcountry.countryCode') 
            //             ->leftJoin('sett_ph_province as currprovince', 'def_person.per_curr_province', '=', 'currprovince.provCode') 
            //             ->leftJoin('sett_ph_city as currcity', 'def_person.per_curr_city', '=', 'currcity.citymunCode') 
            //             ->leftJoin('sett_ph_barangay as currbarangay', 'def_person.per_curr_barangay', '=', 'currbarangay.brgyCode') 

            //             ->leftJoin('sett_ph_country as permcountry', 'def_person.per_perm_country', '=', 'permcountry.countryCode') 
            //             ->leftJoin('sett_ph_province as permprovince', 'def_person.per_perm_province', '=', 'permprovince.provCode') 
            //             ->leftJoin('sett_ph_city as permcity', 'def_person.per_perm_city', '=', 'permcity.citymunCode') 
            //             ->leftJoin('sett_ph_barangay as permbarangay', 'def_person.per_perm_barangay', '=', 'permbarangay.brgyCode') 
            //             ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
            //             ->select(  
            //                 'def_enrollment.*',
            //                 'def_person.*',
            //                 'def_student_identification.ident_identification as studentid',
            //                 'currcountry.name as currcountryname',
            //                 'currprovince.provDesc as currprovincename',
            //                 'currcity.citymunDesc as currcityname',
            //                 'currbarangay.brgyDesc as currbarangayname',

            //                 'permcountry.name as permcountryname',
            //                 'permprovince.provDesc as permprovincename',
            //                 'permcity.citymunDesc as permcityname',
            //                 'permbarangay.brgyDesc as permbarangayname',
            //             )
            //             ->orderBy('def_enrollment.enr_course')
            //             ->orderByDesc('def_enrollment.enr_dateenrolled')
            //             ->where('def_person.per_status', '=',  1)
            //             ->where('def_enrollment.enr_status', '=' , 1)
            //             ->orWhere('def_enrollment.enr_gradelvl', '=' , $gradelvl)
            //             ->orWhere('def_enrollment.enr_program', '=' , $program)
            //             ->orWhere('def_enrollment.enr_course', '=' , $course)
            //             ->get();
            // $count =  DB::table('def_enrollment')
            //             ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
            //             ->select(  
            //                 'def_enrollment.*',
            //                 'def_person.*',
            //             )                        
            //             ->orderBy('def_enrollment.enr_course')
            //             ->orderByDesc('def_enrollment.enr_dateenrolled')
            //             ->where('def_person.per_status', '=',  1)
            //             ->where('def_enrollment.enr_status', '=' , 1)
            //             ->orWhere('def_enrollment.enr_gradelvl', '=' , $gradelvl)
            //             ->orWhere('def_enrollment.enr_program', '=' , $program)
            //             ->orWhere('def_enrollment.enr_course', '=' , $course)
            //             ->count();   
                        
            $demograph = new DefaultsController();
            $demographData = $demograph->getDemograph();
            $barangayData = $demograph->getAllBarangay();
            // $def_person = DB::table('def_person')->get();
            $def_person = $student = DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id')
                        ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                            'def_student_identification.ident_identification as studentid',
                        )
                        ->orderBy('def_enrollment.enr_course')
                        ->orderByDesc('def_enrollment.enr_dateenrolled')
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        ->orWhere('def_enrollment.enr_gradelvl', '=' , $gradelvl)
                        ->orWhere('def_enrollment.enr_program', '=' , $program)
                        ->orWhere('def_enrollment.enr_course', '=' , $course)
                        ->get();

            // 1. Key everything by their UNIQUE geographic code for instant direct lookup
            $countries = collect($demographData['country'])->keyBy('countryID'); 
            $regions   = collect($demographData['region'])->keyBy('regCode'); 
            $provinces = collect($demographData['province'])->keyBy('provCode'); // Key by its own unique code
            $cities    = collect($demographData['city'])->keyBy('citymunCode');   // Key by its own unique code
            $barangays = $barangayData;     // Key by its own unique code
            // $barangays = collect($demographData['barangay'])->keyBy('brgyCode');    // Key by its own unique code

            // 2. Map the person data (Added $regions to the use statement)
            $student = collect($def_person)->map(function ($person) use ($countries, $regions, $provinces, $cities, $barangays) {
                
                // Birth Address Lookups
                $person->per_birth_country  = $countries->get($person->per_birth_country)->name ?? null;
                $person->per_birth_province = $provinces->get($person->per_birth_province)->provDesc ?? null;
                $person->per_birth_city     = $cities->get($person->per_birth_city)->citymunDesc ?? null;

                // Current Address Lookups
                $person->per_curr_country  = $countries->get($person->per_curr_country)->name ?? null;
                $person->per_curr_region   = $regions->get($person->per_curr_region)->regDesc ?? null;
                $person->per_curr_province = $provinces->get($person->per_curr_province)->provDesc ?? null;
                $person->per_curr_city     = $cities->get($person->per_curr_city)->citymunDesc ?? null;
                $person->per_curr_barangay = $barangays->get($person->per_curr_barangay)->brgyDesc ?? null;

                // Permanent Address Lookups
                $person->per_perm_country  = $countries->get($person->per_perm_country)->name ?? null;
                $person->per_perm_region   = $regions->get($person->per_perm_region)->regDesc ?? null;
                $person->per_perm_province = $provinces->get($person->per_perm_province)->provDesc ?? null;
                $person->per_perm_city     = $cities->get($person->per_perm_city)->citymunDesc ?? null;
                $person->per_perm_barangay = $barangays->get($person->per_perm_barangay)->brgyDesc ?? null;

                // Create a complete, clean address string (Fixed duplicate province typo)
                $addressParts = array_filter([
                    $person->per_curr_barangay,
                    $person->per_curr_city,
                    $person->per_curr_province,
                    $person->per_curr_region,
                    $person->per_curr_country
                ]);
                
                $person->full_address = implode(', ', $addressParts);
                return $person;
            })->all();

            $count =  DB::table('def_enrollment')
                    ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                    ->select(  
                        'def_enrollment.*',
                        'def_person.*',
                    )                        
                    ->orderBy('def_enrollment.enr_course')
                    ->orderByDesc('def_enrollment.enr_dateenrolled')
                    ->where('def_person.per_status', '=',  1)
                    ->where('def_enrollment.enr_status', '=' , 1)
                    ->orWhere('def_enrollment.enr_gradelvl', '=' , $gradelvl)
                    ->orWhere('def_enrollment.enr_program', '=' , $program)
                    ->orWhere('def_enrollment.enr_course', '=' , $course)
                    ->count();  

                    
        }
        //para to sa enrollment view listing filter
        else if ($mode==2){
            $student = DB::table('def_enrollment')
                ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                ->select(  
                    'def_enrollment.*',
                    'def_person.*',
                )                        
                ->where('def_person.per_status', '=',  1)
                ->where('def_enrollment.enr_status', '=' , 1)
                ->where(function($query) use ($program, $gradelvl, $course) {
                    if($program !=0 && $gradelvl == 0 && $course == 0){
                        $query->where('def_enrollment.enr_program', '=',  $program);
                    }else if($program !=0 && $gradelvl != 0 && $course == 0){
                        $query->where('def_enrollment.enr_program', '=',  $program)
                        ->where('def_enrollment.enr_gradelvl', '=',  $gradelvl);
                    }else if($program ==0 && $gradelvl != 0 && $course == 0){
                        $query->where('def_enrollment.enr_gradelvl', '=',  $gradelvl);
                    }else if($program !=0 && $gradelvl != 0 && $course == 0){
                        $query->where('def_enrollment.enr_program', '=',  $program)
                        ->where('def_enrollment.enr_gradelvl', '=',  $gradelvl);
                    }else if($program ==0 && $gradelvl == 0 && $course != 0){
                        $query->where('def_enrollment.enr_course', '=',  $course);
                    }else if($program ==0 && $gradelvl != 0 && $course != 0){
                        $query->where('def_enrollment.enr_course', '=',  $course)
                        ->where('def_enrollment.enr_gradelvl', '=',  $gradelvl);
                    }else if($program !=0 && $gradelvl == 0 && $course != 0){
                        $query->where('def_enrollment.enr_program', '=',  $program)
                        ->where('def_enrollment.enr_course', '=',  $course);
                    }else{
                        $query->where('def_enrollment.enr_program', '=',  $program)
                        ->where('def_enrollment.enr_gradelvl', '=',  $gradelvl)
                        ->where('def_enrollment.enr_course', '=',  $course);
                    }
                })
                ->limit($limit)->offset($offset)
                ->get();
            $count = DB::table('def_enrollment')
                ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                ->select(  
                    'def_enrollment.enr_id',
                )                        
                ->where('def_person.per_status', '=',  1)
                ->where('def_enrollment.enr_status', '=' , 1)
                ->where(function($query) use ($program, $gradelvl, $course) {
                    if($program !=0 && $gradelvl == 0 && $course == 0){
                        $query->where('def_enrollment.enr_program', '=',  $program);
                    }else if($program !=0 && $gradelvl != 0 && $course == 0){
                        $query->where('def_enrollment.enr_program', '=',  $program)
                        ->where('def_enrollment.enr_gradelvl', '=',  $gradelvl);
                    }else if($program ==0 && $gradelvl != 0 && $course == 0){
                        $query->where('def_enrollment.enr_gradelvl', '=',  $gradelvl);
                    }else if($program !=0 && $gradelvl != 0 && $course == 0){
                        $query->where('def_enrollment.enr_program', '=',  $program)
                        ->where('def_enrollment.enr_gradelvl', '=',  $gradelvl);
                    }else if($program ==0 && $gradelvl == 0 && $course != 0){
                        $query->where('def_enrollment.enr_course', '=',  $course);
                    }else if($program ==0 && $gradelvl != 0 && $course != 0){
                        $query->where('def_enrollment.enr_course', '=',  $course)
                        ->where('def_enrollment.enr_gradelvl', '=',  $gradelvl);
                    }else if($program !=0 && $gradelvl == 0 && $course != 0){
                        $query->where('def_enrollment.enr_program', '=',  $program)
                        ->where('def_enrollment.enr_course', '=',  $course);
                    }else{
                        $query->where('def_enrollment.enr_program', '=',  $program)
                        ->where('def_enrollment.enr_gradelvl', '=',  $gradelvl)
                        ->where('def_enrollment.enr_course', '=',  $course);
                    }
                })
                // ->limit($limit)->offset($offset)
                ->get();
        }
        else if ($mode==3){ //qr search
            $student = DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                            'def_student_identification.ident_identification as studentid',
                        )
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        ->where('def_student_identification.ident_identification', '=' , $fname)
                        ->get();
            $count =  DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                        )
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        ->where('def_student_identification.ident_identification', '=' , $fname)
                        ->count();  
        }
        else{
             $student = DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->leftJoin('def_student_identification', 'def_person.per_id', '=', 'def_student_identification.ident_personid') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                            'def_student_identification.ident_identification as studentid',
                        )
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        
                        ->where(function($query) use ($fname, $mname, $lname) {
                            $query->orWhere('def_person.per_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('def_person.per_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('def_person.per_lastname', 'like',  '%' . $lname .'%');
                        })
                        // ->where(function($query) use ($program, $gradelvl, $course) {
                        //     $query->orWhere('def_enrollment.enr_gradelvl', '=', $gradelvl)
                        //     ->orWhere('def_enrollment.enr_program', '=',  $program)
                        //     ->orWhere('def_enrollment.enr_course', '=',  $course);
                        // })
                        ->limit($limit)->offset($offset)
                        ->get();
            $count =  DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                        )
                        ->where('def_person.per_status', '=',  1)
                        ->where('def_enrollment.enr_status', '=' , 1)
                        ->where(function($query) use ($fname, $mname, $lname) {
                            $query->orWhere('def_person.per_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('def_person.per_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('def_person.per_lastname', 'like',  '%' . $lname .'%');
                        })
                        // ->where(function($query) use ($program, $gradelvl, $course) {
                        //     $query->orWhere('def_enrollment.enr_gradelvl', '=', $gradelvl)
                        //     ->orWhere('def_enrollment.enr_program', '=',  $program)
                        //     ->orWhere('def_enrollment.enr_course', '=',  $course);
                        // })
                        // ->limit($limit)->offset($offset)
                        ->count();       
        }

        return $data = [
            'data' => $student,
            'count' => $count,
        ];
    }

    public function getStudentByCourse($limit, $offset, $search)
    {
        if($search==204){

            $student = DB::table('def_enrollment')
            ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
            ->select(  
                'def_enrollment.*',
                'def_person.*',
            )->orderBy('def_person.per_id','DESC')
            ->limit($limit)
            ->offset($offset)
            ->get();
                            

            $count = DB::table('def_enrollment')
            ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
            ->select(  
                'def_enrollment.*',
                'def_person.*',
            )->count();
        }
        else{
             $student = DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                        )->orderBy('def_person.per_id','DESC')
                        ->where('per_status', '=',  1)
                        ->where('enr_course', '=',  $search)
                        ->limit($limit)->offset($offset)
                        ->get();
            $count =  DB::table('def_enrollment')
                        ->leftJoin('def_person', 'def_enrollment.enr_personid', '=', 'def_person.per_id') 
                        ->select(  
                            'def_enrollment.*',
                            'def_person.*',
                        )->orderBy('def_person.per_id','DESC')
                        ->where('per_status', '=',  1)
                        ->where('enr_course', '=',  $search)
                        ->limit($limit)->offset($offset)
                        ->count();       
        }

        return $data = [
            'data' => $student,
            'count' => $count,
        ];
    }

    public function addMilestone(Request $req)
    {
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');
        $request = $req->all();

        try{
            DB::beginTransaction();
            foreach ($request as $ms) {
                $milestone = DB::table('def_milestone')
                ->select('mi_id')
                ->where('mi_enrid', '=' , $ms['enr_id'])
                ->where('mi_subjid', '=' , $ms['subj_id'])
                ->first();

                if($milestone){
                    $milestoneid = $milestone->mi_id;

                    $primary = DB::table('def_milestone')
                    ->where('mi_id','=', $milestoneid)
                    ->update([
                        'mi_updatedby' => $ms['user_id'],
                        'mi_crossenr' => $ms['mi_crossenr'],
                        'mi_tag' => $ms['mi_tag'],
                        'mi_status' => 1,
                        'mi_dateupdated' => $date,
                    ]);

                }else{
                
                    $primary = DB::table('def_milestone')->insert([
                        'mi_enrid' =>  $ms['enr_id'],
                        'mi_subjid' =>  $ms['subj_id'],
                        'mi_crossenr' =>  $ms['mi_crossenr'],
                        'mi_tag' =>  $ms['mi_tag'],
                        'mi_completed' =>  0,
                        'mi_date' =>  $date,
                        'mi_addby' => $ms['user_id']
                    ]);
                }
            }   
            DB::commit();    
            return [
                'status' => 200
            ]; 

        }catch(\Exception $e){
            DB::rollBack();
            return [
                'status' => 500
            ];
        }
        

    }

    public function getMilestone($id)
    {
        $milestone = DB::table('def_milestone as a')
            ->leftJoin('def_enrollment as b', 'a.mi_enrid', '=', 'b.enr_id') 
            ->leftJoin('def_subject as c', 'a.mi_subjid', '=', 'c.subj_id') 
            ->leftJoin('def_subject as d', 'c.subj_preq', '=', 'd.subj_id') 
            ->leftJoin('def_faculty_grading_sheet as e', 'a.mi_subjid', '=', 'e.grs_subjid') 
            ->leftJoin('def_employee as f', 'e.grs_addedby', '=', 'f.emp_accid') 
            
            ->select(  
                'b.*',
                'a.*',
                'c.*',
                'c.subj_name as mi_subjname',
                'd.subj_code as subj_preq_code',
                'e.grs_prelims',
                'e.grs_midterms',
                'e.grs_prefinals',
                'e.grs_finals',
                'e.grs_updatedby',
                'f.emp_firstname',
                'f.emp_middlename',
                'f.emp_lastname',
                'f.emp_suffixname',

            )
            ->orderBy('b.enr_dateenrolled','ASC')
            ->where('a.mi_enrid', '=' , $id)
            ->orWhere('e.grs_enrid', '=' , $id)
            ->where('a.mi_status', '=' , 1)
            ->get();
        return $milestone; 
       
    }

    public function generateStudentIDAuto($data)
    {   
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');

        $studiddata = $this->getStudentIdentification(
            $data['enr_personid']
        );

        if ($studiddata) {
            return null;        
        }else{
            $yearShort = date('y');
            $nextYearShort = str_pad(((int)$yearShort + 1) % 100, 2, '0', STR_PAD_LEFT);
            $prefix = $yearShort . $nextYearShort;

            DB::beginTransaction();

            try {
                $latestStudID = DB::table('def_student_identification')
                    ->where('ident_identification', 'like', $prefix . '-%')
                    ->orderBy('ident_idno', 'DESC')
                    ->lockForUpdate()
                    ->first();

                if ($latestStudID) {
                    $parts = explode('-', $latestStudID->ident_identification);

                    $number = (int) $parts[1];
                    $newNumber = str_pad($number + 1, 5, '0', STR_PAD_LEFT);
                } else {
                    $newNumber = '00001';
                }

                $newStudID = $prefix . '-' . $newNumber;

                DB::table('def_student_identification')->insert([
                    'ident_personid' => $data['enr_personid'],
                    'ident_identification' => $newStudID,
                    'ident_addedby' => 0,
                    'ident_dateadded' => $date,
                ]);

                DB::commit();
            } 
            
            catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }       
        }

        // return [
        //     'studentid' => $newStudID,
        //     'studiddata' => $studiddata,
        // ];
        return $newStudID;
       
    }

    public function updateEnrollment(Request $request)
    {
    
    DB::beginTransaction();
    
    try {

        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');

        /*
        |--------------------------------------------------------------------------
        | Generate Student ID
        |--------------------------------------------------------------------------
        */
        $par = [
            'enr_personid' => $request->input('enr_personid'),
        ];

        $studentid = $this->generateStudentIDAuto($par);

        /*
        |--------------------------------------------------------------------------
        | Load Finance Template
        |--------------------------------------------------------------------------
        */
        $finance = new FinanceController();

        $financedata = $finance->getChargesTemplateHeader(
            $request->input('enr_curriculum') ?: 0,
            $request->input('enr_quarter') ?: 0,
            $request->input('enr_program') ?: 0,
            $request->input('enr_course') ?: 0,
            $request->input('enr_gradelvl') ?: 0,
            $request->input('enr_section') ?: 0
        );

        /*
        |--------------------------------------------------------------------------
        | Flatten template data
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
        | Get milestone data and Subject rates
        |--------------------------------------------------------------------------
        */
        $milestonedata = $this->getMilestone(
            $request->input('enr_id')
        );

        $defaultrate = DB::table('def_subject_rate as ds')
                ->leftJoin('def_subject as s', 'ds.subjrate_subjid', '=', 's.subj_id') 
                ->select(  
                    'ds.*',
                    's.subj_extra',
                )
                ->where('ds.subjrate_status', 1)
                ->where('ds.subjrate_course', $request->input('enr_course'))
                ->get();

        /*
        |--------------------------------------------------------------------------
        | Build Maps
        |--------------------------------------------------------------------------
        */
        $milestoneMap = collect($milestonedata)
            ->filter(fn($ms) => !empty($ms->mi_subjid))
            ->keyBy(fn($ms) => (int) $ms->mi_subjid);

        $templateMap = collect($templatePricesData)
            ->filter(fn($tp) => !empty($tp->tuitemp_subjid))
            ->keyBy(fn($tp) => (int) $tp->tuitemp_subjid);
        
        $defaultratedata = [];
            foreach ($defaultrate as $row) {
                 $defaultratedata[] = $row;
            }
        /*
        |--------------------------------------------------------------------------
        | FINAL TEMPLATE DATA
        |--------------------------------------------------------------------------
        |
        | RULES:
        | - KEEP misc/non-subject items ALWAYS
        | - KEEP matched subjects
        | - REMOVE template subjects not in milestone
        | - ADD milestone subjects not in template
        |
        |--------------------------------------------------------------------------
        */
        $finalTemplatePrices = collect();

        /*
        |--------------------------------------------------------------------------
        | KEEP misc / discounts / non-subject items
        |--------------------------------------------------------------------------
        */
        foreach ($templatePricesData as $tp) {

            if (empty($tp->tuitemp_subjid)) {
                $finalTemplatePrices->push($tp);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | KEEP template subjects existing in milestone
        |--------------------------------------------------------------------------
        */
        foreach ($templatePricesData as $tp) {

            if (empty($tp->tuitemp_subjid)) {
                continue;
            }

            if ($milestoneMap->has((int) $tp->tuitemp_subjid)) {
                $finalTemplatePrices->push($tp);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | ADD milestone subjects missing from template
        |--------------------------------------------------------------------------
        */
        foreach ($milestonedata as $ms) {
                    
            // Find matching default subject rate
            $drate = null;
            foreach ($defaultratedata as $dr) {
                if (
                    isset($dr->subjrate_subjid, $ms->mi_subjid) &&
                    (int) $dr->subjrate_subjid === (int) $ms->mi_subjid
                ) {
                    $drate = $dr;
                    break;
                }
            }

            if (empty($ms->mi_subjid)) {
                continue;
            }

            if (!$templateMap->has((int) $ms->mi_subjid)) {

                $item = new \stdClass();

                $item->tuitemp_id = 0;
                $item->tuitemp_desc = $ms->subj_name;
                $item->tuitemp_subjcode = $ms->subj_code;
                $item->tuitemp_subjid = $ms->mi_subjid;

                // $item->tuitemp_lec_price = $drate->subjrate_lec_rate ?? $ms->subj_lec_rate;
                // $item->tuitemp_lab_price = $drate->subjrate_lab_rate ?? $ms->subj_lab_rate;
                $item->tuitemp_lec_price = $drate?->subjrate_lec_rate ?? $ms->subj_lec_rate;
                $item->tuitemp_lab_price = $drate?->subjrate_lab_rate ?? $ms->subj_lab_rate;

                $item->tuitemp_lec = $ms->subj_lec_units;
                $item->tuitemp_lab = $ms->subj_lab_units;
                $item->tuitemp_extra = $ms->subj_extra ?? 0;
                $item->tuitemp_updatedby = $request->input('enr_addedby');

                

                // optional defaults
                // $item->tuitemp_extra = $ms->subj_extra ?? 0;
                // $item->tuitemp_quantity = 1;
                // $item->tuitemp_price = 0;
                // $item->tuitemp_custype = null;
                // $item->tuitemp_custid = null;

                $finalTemplatePrices->push($item);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Final cleaned template prices
        |--------------------------------------------------------------------------
        */
        $templatePricesData = $finalTemplatePrices
            ->values()
            ->all();

        /*
        |--------------------------------------------------------------------------
        | Merge milestone + template and compute totals
        |--------------------------------------------------------------------------
        */
        $totalCost = 0;
        $mergedMilestones = [];
        $deductions_fixed = 0;
        $deductions_percent = 0;
        $subjectsTotal = 0;
        $miscTotal = 0;
        $allMatched = true;
        
            $labtotal = 0;
            $lectotal = 0;
            
        foreach ($milestonedata as $ms) {


            /*
            |--------------------------------------------------------------------------
            | Find matching template and default subject rate
            |--------------------------------------------------------------------------
            */

            $drate = null;
            foreach ($defaultratedata as $dr) {
                if (
                    isset($dr->subjrate_subjid, $ms->mi_subjid) &&
                    (int) $dr->subjrate_subjid === (int) $ms->mi_subjid
                ) {
                    $drate = $dr;
                    break;
                }
            }

            $template = null;
            foreach ($templatePricesData as $tp) {

                if (
                    isset($tp->tuitemp_subjid, $ms->mi_subjid) &&
                    (int) $tp->tuitemp_subjid === (int) $ms->mi_subjid
                ) {
                    $template = $tp;
                    break;
                }
            }

            if ($template === null) {
                $allMatched = false;
            }

            $total_price = 0;
            $mergedItem = clone $ms;

            /*
            |--------------------------------------------------------------------------
            | COMPUTE USING TEMPLATE
            |--------------------------------------------------------------------------
            */

            if ($template) {

                foreach (get_object_vars($template) as $key => $value) {
                    $mergedItem->$key = $value;
                }

                $computedLab = 0;

                if (
                    $template->tuitemp_extra == 1 ||
                    $template->tuitemp_extra == 2 ||
                    $template->tuitemp_extra == 3
                ) {
                    $computedLab = $template->tuitemp_lab * 1;
                } else {
                    $computedLab = $template->tuitemp_lab * 3;
                }

                
                    
                $total_price =
                ((float) ($template->tuitemp_lec_price ?? 0) * (float) ($template->tuitemp_lec ?? 0)) +
                ((float) ($template->tuitemp_lab_price ?? 0) * (float) ($computedLab ?? 0));

                
                $lectotal += ((float) ($template->tuitemp_lec_price ?? 0) * (float) ($template->tuitemp_lec ?? 0)); 
                $labtotal += ((float) ($template->tuitemp_lab_price ?? 0) * (float) ($computedLab ?? 0)); 
                

                $mergedItem->tuitemp_id = $template->tuitemp_id;
                
            }

            /*
            |--------------------------------------------------------------------------
            | FALLBACK TO MILESTONE
            |--------------------------------------------------------------------------
            */
            else {

                $computedLab = 0;

                if (
                    $ms->subj_extra == 1 ||
                    $ms->subj_extra == 2 ||
                    $ms->subj_extra == 3
                ) {
                    $computedLab = $ms->subj_lab_units * 1;
                } else {
                    $computedLab = $ms->subj_lab_units * 3;
                }

                // if($drate){

                //     $total_price =((float) ($drate->subjrate_lec_rate ?? 0) + (float) ($drate->subjrate_lab_rate ?? 0));
                    
                //     $lectotal += (float) ($drate->subjrate_lec_rate ?? 0); 
                //     $labtotal += (float) ($drate->subjrate_lab_rate ?? 0); 

                // }else{

                    $total_price =
                        ((float) ($ms->subj_lec_rate ?? 0) * (float) ($ms->subj_lec_units ?? 0)) +
                        ((float) ($ms->subj_lab_rate ?? 0) * (float) ($computedLab ?? 0));
                    
                    $lectotal += ((float) ($ms->subj_lec_rate ?? 0) * (float) ($ms->subj_lec_units ?? 0)); 
                    $labtotal += ((float) ($ms->subj_lab_rate ?? 0) * (float) ($computedLab ?? 0)); 
                    
                // }
                
                $subjectsTotal += $total_price;
            }

            /*
            |--------------------------------------------------------------------------
            | Exclude already taken subjects
            |--------------------------------------------------------------------------
            */
            if ((int) ($ms->mi_tag ?? 0) !== 1) {
                $totalCost += $total_price;
            }

            $mergedItem->total_price = $total_price;

            $mergedMilestones[] = $mergedItem;
        }

        /*
        |--------------------------------------------------------------------------
        | ADD MISC FEES
        |--------------------------------------------------------------------------
        */
        foreach ($templatePricesData as $tp) {

            if (
                empty($tp->tuitemp_subjid) &&
                $tp->tuitemp_custype == 3
            ) {

                $totalCost += (float) (($tp->tuitemp_price ?? 0) * ($tp->tuitemp_quantity ?? 0));

                $miscTotal += (float) (($tp->tuitemp_price ?? 0) * ($tp->tuitemp_quantity ?? 0));
            }

            if (
                empty($tp->tuitemp_subjid) &&
                $tp->tuitemp_custid == null
            ) {

                $totalCost += (float) (($tp->tuitemp_price ?? 0) * ($tp->tuitemp_quantity ?? 0));

                $miscTotal += (float) (($tp->tuitemp_price ?? 0) * ($tp->tuitemp_quantity ?? 0));
            }
        }

        /*
        |--------------------------------------------------------------------------
        | DEDUCTIONS
        |--------------------------------------------------------------------------
        */
        foreach ($templatePricesData as $tp) {

            if (
                empty($tp->tuitemp_subjid) &&
                $tp->tuitemp_custype == 4
            ) {

                if ($tp->tuitemp_disc_type == 1) {

                    $deductions_percent +=
                        (float) (($tp->tuitemp_price ?? 0) * ($tp->tuitemp_quantity ?? 0));

                } else {

                    $deductions_fixed +=
                        (float) (($tp->tuitemp_price ?? 0) * ($tp->tuitemp_quantity ?? 0));
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SCHOLARSHIP
        |--------------------------------------------------------------------------
        */
        $scholarship_percent = 0;
        $scholarship_fixed = 0;

        $scholarship = DB::table('def_accounts_scholarship')
            ->where('sch_status', '=', 1)
            ->where('sch_personid', '=', $request->input('enr_personid'))
            ->where('sch_enrid', '=', $request->input('enr_id'))
            ->get();

        foreach ($scholarship as $tp) {

            if ($tp->sch_status == 1) {

                if ($tp->sch_type == 1) {
                    $scholarship_percent += $tp->sch_value;
                } else {
                    $scholarship_fixed += $tp->sch_value;
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Other Charges, if already applied bago mag enroll
        |--------------------------------------------------------------------------
        */
        $other_charges_percent = 0;
        $other_charges_fixed = 0;

        $otherCharges = DB::table('def_accounts_other_charges')
            ->where('oth_status', '=', 1)
            ->where('oth_personid', '=', $request->input('enr_personid'))
            ->where('oth_enrid', '=', $request->input('enr_id'))
            ->get();

        foreach ($otherCharges as $tp) {

            if ($tp->oth_status == 1) {

                if ($tp->oth_type == 1) {
                    $other_charges_percent += $tp->oth_value;
                } else {
                    $other_charges_fixed += $tp->oth_value;
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | CHECK SOA
        |--------------------------------------------------------------------------
        */
        $soa = DB::table('def_accounts_student')
            ->where('soa_enrid', '=', $request->input('enr_id'))
            ->where('soa_personid', '=', $request->input('enr_personid'))
            ->where('soa_status', '=', 1)
            ->first();

        $settlement = DB::table('def_accounts_settlement')
            ->where('acs_enrid', '=', $request->input('enr_id'))
            ->where('acs_personid', '=', $request->input('enr_personid'))
            ->where('acs_status', '=', 1)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | GENERATE ACCOUNT
        |--------------------------------------------------------------------------
        */
        if (!$soa) {

            $chargeAmount = ($other_charges_fixed + ($totalCost * ($other_charges_percent / 100)));
 
            $final =
                ($totalCost + $chargeAmount) -
                (
                    ($deductions_fixed + ($totalCost * (float) ($deductions_percent / 100))) +
                    ($scholarship_fixed + ($totalCost * (float) ($scholarship_percent / 100)))
                );

            DB::table('def_accounts_settlement')
                ->where('acs_enrid', '=', $request->input('enr_id'))
                ->where('acs_status', '=', 1)
                ->update([
                    'acs_amount' => $final,
                    'acs_balance' => $final,
                    'acs_dateupdated' => $date,
                    'acs_updatedby' => $request->input('user_id'),
                ]);

            $finance->generateStudentAccount(
                $milestonedata,
                $templatePricesData,
                $settlement
            );

            $msg = "Enrollment updated and student account generated.";
            $status = 200;

        } else {

            $msg = "Student account already exists.";
            $status = 409;
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE ENROLLMENT
        |--------------------------------------------------------------------------
        */
        DB::table('def_enrollment')
            ->where('enr_id', '=', $request->input('enr_id'))
            ->update([
                'enr_curriculum' => $request->input('enr_curriculum'),
                'enr_section' => $request->input('enr_section'),
                'enr_updatedby' => $request->input('enr_updatedby'),
                'enr_dateupdated' => $date,
            ]);

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        DB::commit();
        return [
            'templatePricesData' => $templatePricesData,
            'defaultratedata' => $defaultratedata,
            'milestonedata' => $milestonedata,
            'soa' => $soa,
            'message' => $msg,
            'status' => $status,
            'totalCost' => $totalCost,
            'final' => $final ?? 0,
            'studentid' => $studentid,
            'subjectsTotal' => $subjectsTotal,
            'miscTotal' => $miscTotal,
            'allMatched' => $allMatched,
            'lectotal' => $lectotal,
            'labtotal' => $labtotal,
        ];

    } catch (Exception $ex) {
        DB::rollBack();
        return [
            'status' => 500,
            'msg' => $ex->getMessage(),
        ];
    }
}
    
    // public function updateEnrollment(Request $request){
    //     try{
            
    //         date_default_timezone_set('Asia/Manila');
    //         $date = date('Y-m-d H:i:s');
                
    //         $par = [
    //             'enr_personid' => $request->input('enr_personid'),
    //         ];

    //         $studentid = $this->generateStudentIDAuto($par);
            

    //         $finance = new FinanceController();
    //         $financedata = $finance->getChargesTemplateHeader(
    //             $request->input('enr_curriculum') ?: 0,
    //             $request->input('enr_quarter') ?: 0,
    //             $request->input('enr_program') ?: 0,
    //             $request->input('enr_course') ?: 0,
    //             $request->input('enr_gradelvl') ?: 0,
    //             $request->input('enr_section') ?: 0
    //         );

    //         /*
    //         |--------------------------------------------------------------------------
    //         | Flatten template data (same as Object.values + push in Vue)
    //         |--------------------------------------------------------------------------
    //         */
    //         $templatePricesData = [];
    //         foreach ($financedata['template'] as $template) {
    //             foreach ($template['data'] as $row) {
    //                 $templatePricesData[] = $row;
    //             }
    //         }
    //         /*
    //         |--------------------------------------------------------------------------
    //         | Get milestone data
    //         |--------------------------------------------------------------------------
    //         */
    //         $milestonedata = $this->getMilestone(
    //             $request->input('enr_id')
    //         );

    //         /*
    //         |--------------------------------------------------------------------------
    //         | Filter template prices
    //         | Keep only:
    //         | - subjects existing in milestone
    //         | - non-subject charges (misc, discounts, etc.)
    //         |--------------------------------------------------------------------------
    //         */

    //         // Get all enrolled subject IDs
    //         $milestoneSubjectIds = collect($milestonedata)
    //             ->pluck('mi_subjid')
    //             ->filter()
    //             ->map(fn($id) => (int)$id)
    //             ->toArray();

    //         // Filter template prices
    //         $templatePricesData = collect($templatePricesData)
    //             ->filter(function ($tp) use ($milestoneSubjectIds) {

    //                 // KEEP misc fees / discounts / non-subject items
    //                 if (empty($tp->tuitemp_subjid)) {
    //                     return true;
    //                 }

    //                 // KEEP only enrolled subjects
    //                 return in_array(
    //                     (int)$tp->tuitemp_subjid,
    //                     $milestoneSubjectIds
    //                 );

    //             })
    //             ->values()
    //             ->all();

    //         /*
    //         |--------------------------------------------------------------------------
    //         | Merge milestone + template and compute totals
    //         |--------------------------------------------------------------------------
    //         */
    //         $totalCost = 0;
    //         $mergedMilestones = [];
    //         $deductions_fixed = 0;
    //         $deductions_percent = 0;
    //         $subjectsTotal = 0;
    //         $miscTotal = 0;
    //         $allMatched = true;

    //         foreach ($milestonedata as $ms) {

    //             $template = null;

    //             // Find matching template by subject ID
    //             foreach ($templatePricesData as $tp) {
    //                 if (
    //                     isset($tp->tuitemp_subjid, $ms->mi_subjid) &&
    //                     (int) $tp->tuitemp_subjid === (int) $ms->mi_subjid
    //                 ) {
    //                     $template = $tp;
    //                     break;
    //                 }
    //             }

    //             // if no match found
    //             if ($template === null) {
    //                 $allMatched = false;
    //             }
 
    //             $total_price = 0;
    //             $mergedItem  = clone $ms; // copy object safely

    //             if ($template) {
    //                 // Merge template fields into milestone
    //                 foreach (get_object_vars($template) as $key => $value) {
    //                     $mergedItem->$key = $value;
    //                 }

    //                 // if pe 2 nstp 1, means yung lab is 1 unit lang, so 1 lec unit = 1 fee unit, pero kung hindi extra, 1 lec unit = 3 fee unit, 1 lab unit = 3 fee unit
    //                 $computedLab = 0;
    //                 if($template->tuitemp_extra == 1 || $template->tuitemp_extra == 2 || $template->tuitemp_extra == 3){
    //                     $computedLab = $template->tuitemp_lab * 1;
    //                 } else {
    //                     $computedLab = $template->tuitemp_lab * 3;
    //                 }

    //                 // Compute from template
    //                 $total_price =
    //                     ((float) ($template->tuitemp_lec_price ?? 0) * (float) ($template->tuitemp_lec ?? 0)) +
    //                     ((float) ($template->tuitemp_lab_price ?? 0) * (float) ($computedLab ?? 0));

    //                 // Ensures template exists in UI
    //                 $mergedItem->tuitemp_id = $template->tuitemp_id;

    //             } else {
    //                 $computedLab = 0;
    //                 if($ms->subj_extra == 1 || $ms->subj_extra == 2 || $ms->subj_extra == 3){
    //                     $computedLab = $ms->subj_lab_units * 1;
    //                 } else {
    //                     $computedLab = $ms->subj_lab_units * 3;
    //                 }

    //                 // Fallback to milestone rates
    //                 $total_price =
    //                     ((float) ($ms->subj_lec_rate ?? 0) * (float) (($ms->subj_lec_units) ?? 0)) +
    //                     ((float) ($ms->subj_lab_rate ?? 0) * (float) (($computedLab) ?? 0));
    //                 $subjectsTotal += $total_price;
    //             }

    //             /*
    //             |--------------------------------------------------------------------------
    //             | APPLY CONDITION HERE, mi_tag 1 means exclude from total cost, already taken
    //             |--------------------------------------------------------------------------
    //             */
    //             if ((int) ($ms->mi_tag ?? 0) !== 1) {
    //                 $totalCost += $total_price;
    //             }

    //             // Always attach total_price for UI
    //             $mergedItem->total_price = $total_price;
    //             $mergedMilestones[] = $mergedItem;
    //         }

            
    //         foreach ($templatePricesData as $tp) {
    //             // for items and other charges without subject ID
    //             if (empty($tp->tuitemp_subjid) && $tp->tuitemp_custype == 3) {
    //                 $totalCost += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
    //                 $miscTotal += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
    //             }
    //             if (empty($tp->tuitemp_subjid) && $tp->tuitemp_custid == null) {
    //                 $totalCost += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
    //                 $miscTotal += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
    //             }
    //         }

    //         foreach ($templatePricesData as $tp) {
    //             if (empty($tp->tuitemp_subjid) && $tp->tuitemp_custype == 4) {
    //                 if ($tp->tuitemp_disc_type == 1) {
    //                     $deductions_percent += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
    //                 }else{
    //                     $deductions_fixed += (float) ($tp->tuitemp_price * $tp->tuitemp_quantity ?? 0);
    //                 }
    //             }
    //         }

    //         $scholarship_percent = 0;
    //         $scholarship_fixed = 0;

    //         $scholarship = DB::table('def_accounts_scholarship')
    //                       ->where('sch_status', '=',  1)
    //                       ->where('sch_personid', '=',  $request->input('enr_personid'))
    //                       ->get();

    //         foreach ($scholarship as $tp) {
    //             if ($tp->sch_status == 1) {
    //                 if ($tp->sch_type == 1) { // 1 percent 2 amount
    //                     $scholarship_percent += $tp->sch_value;
    //                 }else{
    //                     $scholarship_fixed += $tp->sch_value;
    //                 }
    //             }
    //         }
            

    //         $soa = DB::table('def_accounts_student')
    //                       ->where('soa_enrid', '=',  $request->input('enr_id'))
    //                       ->where('soa_personid', '=',  $request->input('enr_personid'))
    //                       ->where('soa_status', '=',  1)
    //                       ->first();

    //         $settlement = DB::table('def_accounts_settlement')
    //             ->where('acs_enrid', '=',  $request->input('enr_id'))
    //             ->where('acs_personid', '=',  $request->input('enr_personid'))
    //             ->where('acs_status', '=',  1)
    //             ->get();

    //         if(!$soa){

    //             $final = $totalCost
    //                     -(
    //                         ($deductions_fixed + ($totalCost * (float) ($deductions_percent / 100)))+
    //                         ($scholarship_fixed + ($totalCost * (float) ($scholarship_percent / 100)))
    //                     );

    //              $account = DB::table('def_accounts_settlement')
    //                 ->where('acs_enrid','=', $request->input('enr_id'))
    //                 ->where('acs_status','=', 1)
    //                 ->update([
    //                     'acs_amount' => $final,
    //                     'acs_dateupdated' => $date,
    //                     'acs_updatedby' => $request->input('user_id'),
    //                 ]);

    //             $finance->generateStudentAccount($milestonedata, $templatePricesData, $settlement);
    //             $msg = "Enrollment updated and student account generated.";
    //             $status = 200;
    //         }else{
    //             $msg = "Enrollment updated. Student account already exists.";
    //             $status = 409; 
    //         }

    //         $primary = DB::table('def_enrollment')
    //         ->where('enr_id','=', $request->input('enr_id'))
    //         ->update([
    //             'enr_curriculum' => $request->input('enr_curriculum'),
    //             'enr_section' => $request->input('enr_section'),
    //             'enr_updatedby' => $request->input('enr_updatedby'),
    //             'enr_dateupdated' => $date,
    //         ]);
           
    //         return [
    //             'templatePricesData' => $templatePricesData,
    //             'template' => $template,
    //             'milestonedata' => $milestonedata,
    //             'soa' => $soa,
    //             'message' => $msg,
    //             'status' => $status,
    //             'totalCost' => $totalCost,
    //             'final' => $final,
    //             'studentid' => $studentid,
    //             'subjectsTotal' => $subjectsTotal,
    //             'miscTotal' => $miscTotal,
    //             'allMatched' => $allMatched,
                
    //         ];

    //         // return 204;
    //     }
    //     catch (Exception $ex) {
    //         return [
    //             'status' => 500,
    //             'msg' => $ex->getMessage(),
    //         ];
    //     }
    // }

    public function updateMilestone(Request $request)
    {
        try{
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');
            $primary = DB::table('def_milestone')
            ->where('mi_id','=', $request->input('mi_id'))
            ->update([
                'mi_status' => $request->input('mi_status'),
                'mi_updatedby' => $request->input('mi_updatedby'),
                'mi_dateupdated' => $date,
            ]);
            return 204;
        }
        catch (Exception $ex) {
            return 500;
        }
    }

    public function getCurriculum($limit, $offset, $search)
    {
        if($search == 204){
            $curriculum = DB::table('def_curriculum')->orderBy('curr_id')
            ->where('curr_status', '=' , 1)
            ->get();
            return $curriculum;
        }else{
            $curriculum = DB::table('def_curriculum')
            ->select(  
                'def_curriculum.*',
            )->orderBy('curr_id','DESC')
            ->where('curr_status', '=',  1)
            ->where(function($query) use ($search) {
                $query->where('curr_code', 'like',  '%' . $search .'%')
                ->orWhere('curr_from', 'like',  '%' . $search .'%')
                ->orWhere('curr_to', 'like',  '%' . $search .'%')
                ->orWhere('curr_progid', 'like',  '%' . $search .'%')
                ->orWhere('curr_progtype', 'like',  '%' . $search .'%')
                ->orWhere('curr_tagid', 'like',  '%' . $search .'%');
            })
            ->limit($limit)->offset($offset)
            ->get();
            return $curriculum;
        }
    }

    public function getCurriculumStudent($prog, $type)
    {
        
        $curriculum = DB::table('def_curriculum')->orderBy('curr_id')
        ->where('curr_progid', '=' , $prog)
        ->where('curr_progtype', '=' , $type)
        ->where('curr_status', '=' , 1)
        ->get();
        return $curriculum; 
       
    }

    public function getCurriculumSubject($curr, $sem, $gradelvl)
    {
       if(($sem == 0) && ($gradelvl == 0)){
            $curriculum = DB::table('def_curriculum_tags')
            ->leftJoin('def_subject', 'def_curriculum_tags.currtag_subjid', '=', 'def_subject.subj_id') 
            ->select(  
                'def_subject.*',
                'def_curriculum_tags.*',
            )->orderBy('def_curriculum_tags.currtag_id')
            ->where('def_curriculum_tags.currtag_status', '=' ,1)
            ->where('def_curriculum_tags.currtag_currid', '=' , $curr)
            ->get();
            return $curriculum;
       }else{
            $curriculum = DB::table('def_curriculum_tags')
            ->leftJoin('def_subject', 'def_curriculum_tags.currtag_subjid', '=', 'def_subject.subj_id') 
            ->select(  
                'def_subject.*',
                'def_curriculum_tags.*',
            )->orderBy('def_curriculum_tags.currtag_id')
            ->where('def_curriculum_tags.currtag_status', '=' ,1)
            ->where('def_curriculum_tags.currtag_sem', '=' ,$sem)
            ->where('def_curriculum_tags.currtag_gradelvl', '=' ,$gradelvl)
            ->where('def_curriculum_tags.currtag_currid', '=' , $curr)
            ->get();
            return $curriculum;
       }
       
    }

    public function getSectionCount(Request $params)
    {
        /**
         * 1️⃣ Get launch (DO NOT filter by section)
         */
        $launch = DB::table('def_launch')
        ->where('ln_status', 1)
        ->where('ln_dtype', $params->enr_program)
        ->where('ln_quarter', $params->enr_quarter)
        ->where('ln_course', $params->enr_course)
        ->where('ln_gradelvl', $params->enr_gradelvl)
        ->when($params->enr_curriculum != 0, function ($query) use ($params) {
            $query->where('ln_curriculum', $params->enr_curriculum);
        })
        ->get()
        ->keyBy('ln_section');
        // ->first();

        /**
         * 2️⃣ Get all active sections
         */
        $controller = new DefaultsController();
        $sections = collect($controller->getSection());

        /**
         * 3️⃣ Count enrollments per section
         */
      
        $enrollmentCounts = DB::table('def_enrollment')
            ->select('enr_section', DB::raw('COUNT(*) as total'))
            ->where('enr_status', 1)
            ->where('enr_program', $params->enr_program)
            ->where('enr_quarter', $params->enr_quarter)
            ->where('enr_course', $params->enr_course)
            ->where('enr_gradelvl', $params->enr_gradelvl)
           ->when((int)$params->enr_curriculum !== 0, function ($q) use ($params) {
                $q->where('enr_curriculum', (int)$params->enr_curriculum);
            })
            ->groupBy('enr_section')
            ->pluck('total', 'enr_section');

        /**
         * 4️⃣ Slot limit (from launch)
         */
        // $slotLimit = $launch?->ln_slots ?? 0;

        /**
         * 5️⃣ Build per-section status
         */
        $sectionStatus = $sections->map(function ($section) use ($enrollmentCounts, $launch) {
        $current = $enrollmentCounts[$section->sec_id] ?? 0;

        // ✅ Get launch for THIS section
        $launches = $launch[$section->sec_id] ?? null;

        $slots = $launches?->ln_slots ?? 0;

        return [
            'sec_id'            => $section->sec_id,
            'sec_name'          => $section->sec_name,
            'sec_code'          => $section->sec_code,
            'slots'             => $slots,
            'current_enrolled'  => $current,
            'available_slots'   => max(0, $slots - $current),
            'is_full'           => $slots > 0 && $current >= $slots,
        ];
    });

        /**
         * 6️⃣ Response
         */
        return [
            'launch'   => $launch,
            'sections' => $sectionStatus->values(),
            'params'   => $params->all(),
        ];
    }

    
    public function getlaunchChecker(Request $params)
    {
        if($params->ln_year != 0){ 
            $launch = DB::table('def_launch')
                ->select(  
                    'def_launch.*'
                )
                ->where('ln_status', '=',  1)
                ->where('ln_dtype', '=',  $params->ln_dtype)
                ->where('ln_quarter', '=',  $params->ln_quarter)
                ->where('ln_course', '=',  $params->ln_course)
                ->where('ln_gradelvl', '=',  $params->ln_gradelvl)
                ->where('ln_curriculum', '=',  $params->ln_curriculum)
                ->where('ln_section', '=',  $params->ln_section)
                ->where('ln_year', '=',  $params->ln_year)
                ->first();
        }else{
            $launch = DB::table('def_launch')
                ->select(  
                    'def_launch.*'
                )
                ->where('ln_status', '=',  1)
                ->where('ln_dtype', '=',  $params->ln_dtype)
                ->where('ln_quarter', '=',  $params->ln_quarter)
                ->where('ln_course', '=',  $params->ln_course)
                ->where('ln_gradelvl', '=',  $params->ln_gradelvl)
                ->where('ln_curriculum', '=',  $params->ln_curriculum)
                ->where('ln_section', '=',  $params->ln_section)
                ->first();
        }
       

        return $launch;
    }

    public function getlaunch($limit, $offset, $search, $mode)
    {
        if($mode == 1){ // means filter by course
            $launchQuery = DB::table('def_launch')
                ->leftJoin('def_program', 'def_launch.ln_course', '=', 'def_program.prog_id')
                ->leftJoin('def_section', 'def_launch.ln_section', '=', 'def_section.sec_id')
                ->leftJoin('def_curriculum', 'def_launch.ln_curriculum', '=', 'def_curriculum.curr_id')
                ->leftJoin('def_gradelvl', 'def_launch.ln_gradelvl', '=', 'def_gradelvl.grad_id')
                ->leftJoin('sett_quarter', 'def_launch.ln_quarter', '=', 'sett_quarter.quar_id')
                ->leftJoin('sett_degree_types', 'def_launch.ln_dtype', '=', 'sett_degree_types.dtype_id')
                ->select(
                    'def_launch.*',
                    'def_program.prog_id',
                    'def_program.prog_code',
                    'def_program.prog_name',
                    'def_section.sec_id',
                    'def_section.sec_name',
                    'def_curriculum.curr_id',
                    'def_curriculum.curr_code',
                    'def_gradelvl.grad_id',
                    'def_gradelvl.grad_code',
                    'def_gradelvl.grad_name',
                    'def_gradelvl.grad_dtypeid',
                    'sett_quarter.quar_id',
                    'sett_quarter.quar_desc',
                    'sett_quarter.quar_code',
                    'sett_degree_types.dtype_id',
                    'sett_degree_types.dtype_desc'
                )
                ->where('ln_status', 1)
                ->where('ln_course', $search)
                ->orderBy('def_launch.ln_id', 'DESC');

            // Get the results
            $launch = $launchQuery->get();

            // Get the count using the same query
            $count = (clone $launchQuery)->count();
        }else{
            if($search==204){
                $launch = DB::table('def_launch')
                ->leftJoin('def_program', 'def_launch.ln_course', '=', 'def_program.prog_id') 
                ->leftJoin('def_section', 'def_launch.ln_section', '=', 'def_section.sec_id')
                ->leftJoin('def_curriculum', 'def_launch.ln_curriculum', '=', 'def_curriculum.curr_id')
                ->leftJoin('def_gradelvl', 'def_launch.ln_gradelvl', '=', 'def_gradelvl.grad_id')
                ->leftJoin('sett_quarter', 'def_launch.ln_quarter', '=', 'sett_quarter.quar_id')
                ->leftJoin('sett_degree_types', 'def_launch.ln_dtype', '=', 'sett_degree_types.dtype_id')
                ->select(  
                    'def_launch.*',
                    'def_program.prog_id',
                    'def_program.prog_code',
                    'def_program.prog_name',
                    'def_section.sec_id',
                    'def_section.sec_name',
                    'def_curriculum.curr_id',
                    'def_curriculum.curr_code',
                    'def_gradelvl.grad_id',
                    'def_gradelvl.grad_code',
                    'def_gradelvl.grad_name',
                    'def_gradelvl.grad_dtypeid',
                    'sett_quarter.quar_id',
                    'sett_quarter.quar_desc',
                    'sett_quarter.quar_code',
                    'sett_degree_types.dtype_id',
                    'sett_degree_types.dtype_desc',

                )->orderBy('def_launch.ln_id','DESC')
                ->limit($limit)
                ->offset($offset)
                ->get();
                                

                $count = DB::table('def_launch')
                ->leftJoin('def_program', 'def_launch.ln_course', '=', 'def_program.prog_id') 
                ->leftJoin('def_section', 'def_launch.ln_section', '=', 'def_section.sec_id')
                ->leftJoin('def_curriculum', 'def_launch.ln_curriculum', '=', 'def_curriculum.curr_id')
                ->leftJoin('def_gradelvl', 'def_launch.ln_gradelvl', '=', 'def_gradelvl.grad_id')
                ->leftJoin('sett_quarter', 'def_launch.ln_quarter', '=', 'sett_quarter.quar_id')
                ->leftJoin('sett_degree_types', 'def_launch.ln_dtype', '=', 'sett_degree_types.dtype_id')
                ->select(  
                    'def_launch.*',
                )->count();
            }
            else{
                $launch = DB::table('def_launch')
                            ->leftJoin('def_program', 'def_launch.ln_course', '=', 'def_program.prog_id') 
                            ->leftJoin('def_section', 'def_launch.ln_section', '=', 'def_section.sec_id')
                            ->leftJoin('def_curriculum', 'def_launch.ln_curriculum', '=', 'def_curriculum.curr_id')
                            ->leftJoin('def_gradelvl', 'def_launch.ln_gradelvl', '=', 'def_gradelvl.grad_id')
                            ->leftJoin('sett_quarter', 'def_launch.ln_quarter', '=', 'sett_quarter.quar_id')
                            ->leftJoin('sett_degree_types', 'def_launch.ln_dtype', '=', 'sett_degree_types.dtype_id')
                            ->select(  
                                'def_launch.*',
                                'def_program.prog_id',
                                'def_program.prog_code',
                                'def_program.prog_name',
                                'def_section.sec_id',
                                'def_section.sec_name',
                                'def_curriculum.curr_id',
                                'def_curriculum.curr_code',
                                'def_gradelvl.grad_id',
                                'def_gradelvl.grad_code',
                                'def_gradelvl.grad_name',
                                'def_gradelvl.grad_dtypeid',
                                'sett_quarter.quar_id',
                                'sett_quarter.quar_desc',
                                'sett_quarter.quar_code',
                                'sett_degree_types.dtype_id',
                                'sett_degree_types.dtype_desc',
                
                            )->orderBy('def_launch.ln_id','DESC')
                            ->where('ln_status', '=',  1)
                            ->where(function($query) use ($search) {
                                $query->where('def_launch.ln_year', 'like',  '%' . $search .'%')
                                ->orWhere('def_launch.ln_slots', 'like',  '%' . $search .'%')
                                ->orWhere('def_program.prog_name', 'like',  '%' . $search .'%')
                                ->orWhere('sett_quarter.quar_desc', 'like',  '%' . $search .'%')
                                ->orWhere('sett_degree_types.dtype_desc', 'like',  '%' . $search .'%')
                                ->orWhere('def_section.sec_name', 'like',  '%' . $search .'%')
                                ->orWhere('def_gradelvl.grad_name', 'like',  '%' . $search .'%');
                            })
                            ->limit($limit)->offset($offset)
                            ->get();
                $count =  DB::table('def_launch')
                            ->leftJoin('def_program', 'def_launch.ln_course', '=', 'def_program.prog_id') 
                            ->leftJoin('def_section', 'def_launch.ln_section', '=', 'def_section.sec_id')
                            ->leftJoin('def_curriculum', 'def_launch.ln_curriculum', '=', 'def_curriculum.curr_id')
                            ->leftJoin('def_gradelvl', 'def_launch.ln_gradelvl', '=', 'def_gradelvl.grad_id')
                            ->leftJoin('sett_quarter', 'def_launch.ln_quarter', '=', 'sett_quarter.quar_id')
                            ->leftJoin('sett_degree_types', 'def_launch.ln_dtype', '=', 'sett_degree_types.dtype_id')
                            ->select(  
                                'def_launch.*'
                            )->orderBy('def_launch.ln_id','DESC')
                            ->where('ln_status', '=',  1)
                            ->where(function($query) use ($search) {
                                $query->where('def_launch.ln_year', 'like',  '%' . $search .'%')
                                ->orWhere('def_launch.ln_slots', 'like',  '%' . $search .'%')
                                ->orWhere('def_program.prog_name', 'like',  '%' . $search .'%')
                                ->orWhere('sett_quarter.quar_desc', 'like',  '%' . $search .'%')
                                ->orWhere('sett_degree_types.dtype_desc', 'like',  '%' . $search .'%')
                                ->orWhere('def_section.sec_name', 'like',  '%' . $search .'%')
                                ->orWhere('def_gradelvl.grad_name', 'like',  '%' . $search .'%');
                            })
                            // ->limit($limit)->offset($offset)
                            ->count();       
            }
        }

       

        return $data = [
            'data' => $launch,
            'count' => $count,
        ];
    }

    public function addLaunch(Request $request)
    {
       try{
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');

            $primary = DB::table('def_launch')->insert([
                'ln_dtype' => $request->input('ln_dtype'),
                'ln_quarter' => $request->input('ln_quarter'),
                'ln_course' => $request->input('ln_course'),
                'ln_gradelvl' => $request->input('ln_gradelvl'),
                'ln_curriculum' => $request->input('ln_curriculum'),
                'ln_section' => $request->input('ln_section'),
                'ln_slots' => $request->input('ln_slots'),
                'ln_year' => $request->input('ln_year'),
                'ln_addedby' => $request->input('ln_addedby'),
                'ln_dateadded' => $date
            ]);
            return 204;
        }
        catch (Exception $ex) {
            return 500;
        }
    }

    public function addSchedule(Request $request)
    {
       date_default_timezone_set('Asia/Manila');
       $date = date('Y-m-d H:i:s');
       
       DB::beginTransaction();

       try{
            foreach ($request->all() as $ms){

                if(isset($ms['sched_id']) && $ms['sched_id']){
                    $s1 = DB::table('def_launch_schedule')
                        ->where('sched_id','=', $ms['sched_id'])
                        ->update([
                            "sched_time" => $ms['sched_time'],
                            "sched_mergeable" => $ms['sched_mergeable'],
                            
                            "sched_mon" => $ms['sched_mon'],
                            "sched_mon_code" => $ms['sched_mon_code'],
                            "sched_mon_bid" => $ms['sched_mon_bid'],
                            "sched_mon_classrid" => $ms['sched_mon_classrid'],
                            "sched_mon_mergeable" => $ms['sched_mon_mergeable'],
                            "sched_mon_mergedto" => $ms['sched_mon_mergedto'],
                            "sched_mon_faculty" => $ms['sched_mon_faculty'],

                            "sched_tue" => $ms['sched_tue'],
                            "sched_tue_code" => $ms['sched_tue_code'],
                            "sched_tue_bid" => $ms['sched_tue_bid'],
                            "sched_tue_classrid" => $ms['sched_tue_classrid'],
                            "sched_tue_mergeable" => $ms['sched_tue_mergeable'],
                            "sched_tue_mergedto" => $ms['sched_tue_mergedto'],
                            "sched_tue_faculty" => $ms['sched_tue_faculty'],

                            "sched_wed" => $ms['sched_wed'],
                            "sched_wed_code" => $ms['sched_wed_code'],
                            "sched_wed_bid" => $ms['sched_wed_bid'],
                            "sched_wed_classrid" => $ms['sched_wed_classrid'],
                            "sched_wed_mergeable" => $ms['sched_wed_mergeable'],
                            "sched_wed_mergedto" => $ms['sched_wed_mergedto'],
                            "sched_wed_faculty" => $ms['sched_wed_faculty'],

                            "sched_thurs" => $ms['sched_thurs'],
                            "sched_thurs_code" => $ms['sched_thurs_code'],
                            "sched_thurs_bid" => $ms['sched_thurs_bid'],
                            "sched_thurs_classrid" => $ms['sched_thurs_classrid'],
                            "sched_thurs_mergeable" => $ms['sched_thurs_mergeable'],
                            "sched_thurs_mergedto" => $ms['sched_thurs_mergedto'],
                            "sched_thurs_faculty" => $ms['sched_thurs_faculty'],

                            "sched_fri" => $ms['sched_fri'],
                            "sched_fri_code" => $ms['sched_fri_code'],
                            "sched_fri_bid" => $ms['sched_fri_bid'],
                            "sched_fri_classrid" => $ms['sched_fri_classrid'],
                            "sched_fri_mergeable" => $ms['sched_fri_mergeable'],
                            "sched_fri_mergedto" => $ms['sched_fri_mergedto'],
                            "sched_fri_faculty" => $ms['sched_fri_faculty'],

                            "sched_sat" => $ms['sched_sat'],
                            "sched_sat_code" => $ms['sched_sat_code'],
                            "sched_sat_bid" => $ms['sched_sat_bid'],
                            "sched_sat_classrid" => $ms['sched_sat_classrid'],
                            "sched_sat_mergeable" => $ms['sched_sat_mergeable'],
                            "sched_sat_mergedto" => $ms['sched_sat_mergedto'],
                            "sched_sat_faculty" => $ms['sched_sat_faculty'],

                            "sched_sun" => $ms['sched_sun'],
                            "sched_sun_code" => $ms['sched_sun_code'],
                            "sched_sun_bid" => $ms['sched_sun_bid'],
                            "sched_sun_classrid" => $ms['sched_sun_classrid'],
                            "sched_sun_mergeable" => $ms['sched_sun_mergeable'],
                            "sched_sun_mergedto" => $ms['sched_sun_mergedto'],
                            "sched_sun_faculty" => $ms['sched_sun_faculty'],

                            "sched_lnid" => $ms['sched_lnid'],
                    ]);

                    if(empty($ms['sched_mon'])){
                        if($ms['sched_mon_remove'] == true){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->update([
                                "occ_mon_schedid" => null
                            ]);
                            // return 'yey nag update amputa';

                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_mon_faculty_occid'])
                            ->delete();    
                        }
                        
                    }else{
                        // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                        if($ms['sched_mon_mergedto'] == ''){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->where('occ_mon_bid','=', $ms['sched_mon_bid'])
                            ->where('occ_mon_classrid','=', $ms['sched_mon_classrid'])
                            ->update([
                                "occ_mon_schedid" =>  $ms['sched_id']
                            ]);
                        }

                        if($ms['sched_mon_faculty_occid']){
                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_mon_faculty_occid'])
                            ->update([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_mon_faculty'],
                                "occ_subjid" =>  $ms['sched_mon'],
                            ]);
                        }else{
                            $s3 = DB::table('def_launch_occupancy_faculty')
                            ->insert([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_mon_faculty'],
                                "occ_subjid" =>  $ms['sched_mon'],
                                "occ_day" =>  'Monday',
                            ]); 
                        }
    
                    }

                    if(empty($ms['sched_tue'])){
                        if($ms['sched_tue_remove'] == true){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->update([
                                "occ_tue_schedid" => null
                            ]);

                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_tue_faculty_occid'])
                            ->delete();    
                        }
                        
                    }else{
                    // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                        if(empty($ms['sched_tue_mergedto'])){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->where('occ_tue_bid','=', $ms['sched_tue_bid'])
                            ->where('occ_tue_classrid','=', $ms['sched_tue_classrid'])
                            ->update([
                                "occ_tue_schedid" =>  $ms['sched_id']
                            ]);
                        }

                        if($ms['sched_tue_faculty_occid']){
                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_tue_faculty_occid'])
                            ->update([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_tue_faculty'],
                                "occ_subjid" =>  $ms['sched_tue'],
                            ]);   
                        }else{
                            $s3 = DB::table('def_launch_occupancy_faculty')
                            ->insert([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_tue_faculty'],
                                "occ_subjid" =>  $ms['sched_tue'],
                                "occ_day" =>  'Tuesday',
                            ]); 
                        }
                    }

                    if(empty($ms['sched_wed'])){
                        if($ms['sched_wed_remove'] == true){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->update([
                                "occ_wed_schedid" => null,
                            ]);

                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_wed_faculty_occid'])
                            ->delete();      
                        }
                    
                    }else{
                        // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                        if(empty($ms['sched_wed_mergedto'])){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->where('occ_wed_bid','=', $ms['sched_wed_bid'])
                            ->where('occ_wed_classrid','=', $ms['sched_wed_classrid'])
                            ->update([
                                "occ_wed_schedid" =>  $ms['sched_id']
                            ]);
                        }
                        
                        if($ms['sched_wed_faculty_occid']){
                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_wed_faculty_occid'])
                            ->update([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_wed_faculty'],
                                "occ_subjid" =>  $ms['sched_wed'],
                            ]);
                        }else{
                            $s3 = DB::table('def_launch_occupancy_faculty')
                            ->insert([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_wed_faculty'],
                                "occ_subjid" =>  $ms['sched_wed'],
                                "occ_day" =>  'Wednesday',
                            ]); 
                        }
                        
                    }

                    if(empty($ms['sched_thurs'])){
                        if($ms['sched_thurs_remove'] == true){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->update([
                                "occ_thurs_schedid" => null
                            ]);

                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_thurs_faculty_occid'])
                            ->delete();       
                        }
                        
                    }else{
                        // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                        if(empty($ms['sched_thurs_mergedto'])){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->where('occ_thurs_bid','=', $ms['sched_thurs_bid'])
                            ->where('occ_thurs_classrid','=', $ms['sched_thurs_classrid'])
                            ->update([
                                "occ_thurs_schedid" =>  $ms['sched_id']
                            ]);
                        }
                        
                        if($ms['sched_thurs_faculty_occid']){
                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_thurs_faculty_occid'])
                            ->update([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_thurs_faculty'],
                                "occ_subjid" =>  $ms['sched_thurs'],
                            ]);
                        }else{
                            $s3 = DB::table('def_launch_occupancy_faculty')
                            ->insert([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_thurs_faculty'],
                                "occ_subjid" =>  $ms['sched_thurs'],
                                "occ_day" =>  'Thursday',
                            ]);
                        }

                        
                    }

                    if(empty($ms['sched_fri'])){
                        if($ms['sched_fri_remove'] == true){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->update([
                                "occ_fri_schedid" => null
                            ]);

                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_fri_faculty_occid'])
                            ->delete();        
                        }
                        
                    }else{
                        // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                        if(empty($ms['sched_fri_mergedto'])){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->where('occ_fri_bid','=', $ms['sched_fri_bid'])
                            ->where('occ_fri_classrid','=', $ms['sched_fri_classrid'])
                            ->update([
                                "occ_fri_schedid" =>  $ms['sched_id']
                            ]);
                        }
                        
                        if($ms['sched_fri_faculty_occid']){
                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_fri_faculty_occid'])
                            ->update([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_fri_faculty'],
                                "occ_subjid" =>  $ms['sched_fri'],
                            ]);
                        }else{
                            $s3 = DB::table('def_launch_occupancy_faculty')
                            ->insert([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_fri_faculty'],
                                "occ_subjid" =>  $ms['sched_fri'],
                                "occ_day" =>  'Friday',
                            ]);
                        }
                                
                    }

                    if(empty($ms['sched_sat'])){
                        if($ms['sched_sat_remove'] == true){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->update([
                                "occ_sat_schedid" => null
                            ]);

                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_sat_faculty_occid'])
                            ->delete();        
                        }
                    
                    }else{
                        // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                        if(empty($ms['sched_sat_mergedto'])){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->where('occ_sat_bid','=', $ms['sched_sat_bid'])
                            ->where('occ_sat_classrid','=', $ms['sched_sat_classrid'])
                            ->update([
                                "occ_sat_schedid" =>  $ms['sched_id']
                            ]);
                        }
                        
                        if($ms['sched_sat_faculty_occid']){
                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_sat_faculty_occid'])
                            ->update([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_sat_faculty'],
                                "occ_subjid" =>  $ms['sched_sat'],
                            ]);
                        }else{
                            $s3 = DB::table('def_launch_occupancy_faculty')
                            ->insert([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_sat_faculty'],
                                "occ_subjid" =>  $ms['sched_sat'],
                                "occ_day" =>  'Saturday',
                            ]);
                        }
                                    
                    }

                    if(empty($ms['sched_sun'])){
                        if($ms['sched_sun_remove'] == true){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->update([
                                "occ_sun_schedid" => null
                            ]);

                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_sun_faculty_occid'])
                            ->delete();        
                        }
                    
                    }else{
                        // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                        if(empty($ms['sched_sun_mergedto'])){
                            $s1 = DB::table('def_launch_occupancy_subjects')
                            ->where('occ_time','=', $ms['sched_time'])
                            ->where('occ_sun_bid','=', $ms['sched_sun_bid'])
                            ->where('occ_sun_classrid','=', $ms['sched_sun_classrid'])
                            ->update([
                                "occ_sun_schedid" =>  $ms['sched_id']
                            ]);
                        }
                        
                        if($ms['sched_sun_faculty_occid']){
                            $s2 = DB::table('def_launch_occupancy_faculty')
                            ->where('occ_id','=', $ms['sched_sun_faculty_occid'])
                            ->update([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_sun_faculty'],
                                "occ_subjid" =>  $ms['sched_sun'],
                            ]);
                        }else{
                            $s3 = DB::table('def_launch_occupancy_faculty')
                            ->insert([
                                "occ_time" =>  $ms['sched_time'],
                                "occ_lnid" =>  $ms['sched_lnid'],
                                "occ_faculty" =>  $ms['sched_sun_faculty'],
                                "occ_subjid" =>  $ms['sched_sun'],
                                "occ_day" =>  'Sunday',
                            ]);
                        }
                                    
                    }

                }
                else{
                    $s1 = DB::table('def_launch_schedule')->insert([
                        'sched_lnid' => $ms['sched_lnid'],
                        'sched_time' => $ms['sched_time'],

                        'sched_mon' => $ms['sched_mon'],
                        'sched_mon_code' => $ms['sched_mon_code'],
                        'sched_mon_bid' => $ms['sched_mon_bid'],
                        'sched_mon_classrid' => $ms['sched_mon_classrid'],
                        'sched_mon_mergeable' => $ms['sched_mon_mergeable'],
                        "sched_mon_mergedto" => $ms['sched_mon_mergedto'],
                        "sched_mon_faculty" => $ms['sched_mon_faculty'],

                        'sched_tue' => $ms['sched_tue'],
                        'sched_tue_code' => $ms['sched_tue_code'],
                        'sched_tue_bid' => $ms['sched_tue_bid'],
                        'sched_tue_classrid' => $ms['sched_tue_classrid'],
                        'sched_tue_mergeable' => $ms['sched_tue_mergeable'],
                        "sched_tue_mergedto" => $ms['sched_tue_mergedto'],
                        "sched_tue_faculty" => $ms['sched_tue_faculty'],

                        'sched_wed' => $ms['sched_wed'],
                        'sched_wed_code' => $ms['sched_wed_code'],
                        'sched_wed_bid' => $ms['sched_wed_bid'],
                        'sched_wed_classrid' => $ms['sched_wed_classrid'],
                        'sched_wed_mergeable' => $ms['sched_wed_mergeable'],
                        "sched_wed_mergedto" => $ms['sched_wed_mergedto'],
                        "sched_wed_faculty" => $ms['sched_wed_faculty'],

                        'sched_thurs' => $ms['sched_thurs'],
                        'sched_thurs_code' => $ms['sched_thurs_code'],
                        'sched_thurs_bid' => $ms['sched_thurs_bid'],
                        'sched_thurs_classrid' => $ms['sched_thurs_classrid'],
                        'sched_thurs_mergeable' => $ms['sched_thurs_mergeable'],
                        "sched_thurs_mergedto" => $ms['sched_thurs_mergedto'],
                        "sched_thurs_faculty" => $ms['sched_thurs_faculty'],

                        'sched_fri' => $ms['sched_fri'],
                        'sched_fri_code' => $ms['sched_fri_code'],
                        'sched_fri_bid' => $ms['sched_fri_bid'],
                        'sched_fri_classrid' => $ms['sched_fri_classrid'],
                        'sched_fri_mergeable' => $ms['sched_fri_mergeable'],
                        "sched_fri_mergedto" => $ms['sched_fri_mergedto'],
                        "sched_fri_faculty" => $ms['sched_fri_faculty'],

                        'sched_sat' => $ms['sched_sat'],
                        'sched_sat_code' => $ms['sched_sat_code'],
                        'sched_sat_bid' => $ms['sched_sat_bid'],
                        'sched_sat_classrid' => $ms['sched_sat_classrid'],
                        'sched_sat_mergeable' => $ms['sched_sat_mergeable'],
                        "sched_sat_mergedto" => $ms['sched_sat_mergedto'],
                        "sched_sat_faculty" => $ms['sched_sat_faculty'],

                        'sched_sun' => $ms['sched_sun'],
                        'sched_sun_code' => $ms['sched_sun_code'],
                        'sched_sun_bid' => $ms['sched_sun_bid'],
                        'sched_sun_classrid' => $ms['sched_sun_classrid'],
                        'sched_sun_mergeable' => $ms['sched_sun_mergeable'],
                        "sched_sun_mergedto" => $ms['sched_sun_mergedto'],
                        "sched_sun_faculty" => $ms['sched_sun_faculty'],
    
                        
                        'sched_addedby' => $ms['sched_addedby'],
                        'sched_dateadded' => $date
                    ]);

                    $schedid = DB::table('def_launch_schedule')
                        ->select('sched_id')
                        ->where('sched_lnid', '=',  $ms['sched_lnid'])
                        ->where('sched_time', '=',  $ms['sched_time'])
                        ->where('sched_status', '=', 1)
                        ->first();

                    if(empty($ms['sched_mon'] ?? null)){
                        if(($ms['sched_mon_remove'] ?? false) == true){

                            DB::table('def_launch_occupancy_subjects')
                                ->where('occ_time', $ms['sched_time'])
                                ->update([
                                    "occ_mon_schedid" => null
                                ]);

                            if(!empty($ms['sched_mon_faculty_occid'] ?? null)){
                                DB::table('def_launch_occupancy_faculty')
                                    ->where('occ_id', $ms['sched_mon_faculty_occid'])
                                    ->delete();
                            }
                        }
                    }

                    if(empty($ms['sched_tue'] ?? null)){
                        if(($ms['sched_tue_remove'] ?? false) == true){

                            DB::table('def_launch_occupancy_subjects')
                                ->where('occ_time', $ms['sched_time'])
                                ->update([
                                    "occ_tue_schedid" => null
                                ]);

                            if(!empty($ms['sched_tue_faculty_occid'] ?? null)){
                                DB::table('def_launch_occupancy_faculty')
                                    ->where('occ_id', $ms['sched_tue_faculty_occid'])
                                    ->delete();
                            }
                        }
                    }

                    if(empty($ms['sched_wed'] ?? null)){
                        if(($ms['sched_wed_remove'] ?? false) == true){

                            DB::table('def_launch_occupancy_subjects')
                                ->where('occ_time', $ms['sched_time'])
                                ->update([
                                    "occ_wed_schedid" => null
                                ]);

                            if(!empty($ms['sched_wed_faculty_occid'] ?? null)){
                                DB::table('def_launch_occupancy_faculty')
                                    ->where('occ_id', $ms['sched_wed_faculty_occid'])
                                    ->delete();
                            }
                        }
                    }

                    if(empty($ms['sched_thurs'] ?? null)){
                        if(($ms['sched_thurs_remove'] ?? false) == true){

                            DB::table('def_launch_occupancy_subjects')
                                ->where('occ_time', $ms['sched_time'])
                                ->update([
                                    "occ_thurs_schedid" => null
                                ]);

                            if(!empty($ms['sched_thurs_faculty_occid'] ?? null)){
                                DB::table('def_launch_occupancy_faculty')
                                    ->where('occ_id', $ms['sched_thurs_faculty_occid'])
                                    ->delete();
                            }
                        }
                    }

                    if(empty($ms['sched_fri'] ?? null)){
                        if(($ms['sched_fri_remove'] ?? false) == true){

                            DB::table('def_launch_occupancy_subjects')
                                ->where('occ_time', $ms['sched_time'])
                                ->update([
                                    "occ_fri_schedid" => null
                                ]);

                            if(!empty($ms['sched_fri_faculty_occid'] ?? null)){
                                DB::table('def_launch_occupancy_faculty')
                                    ->where('occ_id', $ms['sched_fri_faculty_occid'])
                                    ->delete();
                            }
                        }
                    }

                    if(empty($ms['sched_sat'] ?? null)){
                        if(($ms['sched_sat_remove'] ?? false) == true){

                            DB::table('def_launch_occupancy_subjects')
                                ->where('occ_time', $ms['sched_time'])
                                ->update([
                                    "occ_sat_schedid" => null
                                ]);

                            if(!empty($ms['sched_sat_faculty_occid'] ?? null)){
                                DB::table('def_launch_occupancy_faculty')
                                    ->where('occ_id', $ms['sched_sat_faculty_occid'])
                                    ->delete();
                            }
                        }
                    }

                    if(empty($ms['sched_sun'] ?? null)){
                        if(($ms['sched_sun_remove'] ?? false) == true){

                            DB::table('def_launch_occupancy_subjects')
                                ->where('occ_time', $ms['sched_time'])
                                ->update([
                                    "occ_sun_schedid" => null
                                ]);

                            if(!empty($ms['sched_sun_faculty_occid'] ?? null)){
                                DB::table('def_launch_occupancy_faculty')
                                    ->where('occ_id', $ms['sched_sun_faculty_occid'])
                                    ->delete();
                            }
                        }
                    }

                    
                    // if(empty($request['sched_mon'])){
                    //     if($request['sched_mon_remove'] == true){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $request['sched_time'])
                    //         ->update([
                    //             "occ_mon_schedid" => null
                    //         ]);

                    //         $s2 = DB::table('def_launch_occupancy_faculty')
                    //         ->where('occ_id','=', $request['sched_mon_faculty_occid'])
                    //         ->delete();        
                    //     }
                        
                    // }else{
                    //     // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                    //     if(empty($ms['sched_mon_mergedto'])){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->where('occ_mon_bid','=', $ms['sched_mon_bid'])
                    //         ->where('occ_mon_classrid','=', $ms['sched_mon_classrid'])
                    //         ->update([
                    //             "occ_mon_schedid" =>  $schedid->sched_id
                    //         ]);
                    //     }
                    
                        
                    //     $s2 = DB::table('def_launch_occupancy_faculty')
                    //     ->insert([
                    //         "occ_time" =>  $ms['sched_time'],
                    //         "occ_lnid" =>  $ms['sched_lnid'],
                    //         "occ_faculty" =>  $ms['sched_mon_faculty'],
                    //         "occ_subjid" =>  $ms['sched_mon'],
                    //         "occ_day" =>  'Monday',
                    //     ]);       
                    // }

                    // if(empty($ms['sched_tue'])){
                    //     if($ms['sched_tue_remove'] == true){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->update([
                    //             "occ_tue_schedid" => null
                    //         ]);

                    //         $s2 = DB::table('def_launch_occupancy_faculty')
                    //         ->where('occ_id','=', $ms['sched_tue_faculty_occid'])
                    //         ->delete();        
                    //     }

                    // }else{
                    //     // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                    //     if(empty($ms['sched_tue_mergedto'])){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //             ->where('occ_time','=', $ms['sched_time'])
                    //             ->where('occ_tue_bid','=', $ms['sched_tue_bid'])
                    //             ->where('occ_tue_classrid','=', $ms['sched_tue_classrid'])
                    //             ->update([
                    //                 "occ_tue_schedid" =>  $schedid->sched_id
                    //             ]);
                    //     }
                        
                    //     $s2 = DB::table('def_launch_occupancy_faculty')
                    //     ->insert([
                    //         "occ_time" =>  $ms['sched_time'],
                    //         "occ_lnid" =>  $ms['sched_lnid'],
                    //         "occ_faculty" =>  $ms['sched_tue_faculty'],
                    //         "occ_subjid" =>  $ms['sched_tue'],
                    //         "occ_day" =>  'Tuesday',
                    //     ]);        
                    // }

                    // if(empty($ms['sched_wed'])){
                    //     if($ms['sched_wed_remove'] == true){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->update([
                    //             "occ_wed_schedid" => null
                    //         ]);

                    //         $s2 = DB::table('def_launch_occupancy_faculty')
                    //         ->where('occ_id','=', $ms['sched_wed_faculty_occid'])
                    //         ->delete();        
                    //     }
                        
                    // }else{
                    //     // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                    //     if(empty($ms['sched_wed_mergedto'])){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->where('occ_wed_bid','=', $ms['sched_wed_bid'])
                    //         ->where('occ_wed_classrid','=', $ms['sched_wed_classrid'])
                    //         ->update([
                    //             "occ_wed_schedid" =>  $schedid->sched_id
                    //         ]);
                    //     }
                    //     $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->where('occ_wed_bid','=', $ms['sched_wed_bid'])
                    //         ->where('occ_wed_classrid','=', $ms['sched_wed_classrid'])
                    //         ->update([
                    //             "occ_wed_schedid" =>  $schedid->sched_id
                    //         ]);

                    //     $s2 = DB::table('def_launch_occupancy_faculty')
                    //     ->insert([
                    //         "occ_time" =>  $ms['sched_time'],
                    //         "occ_lnid" =>  $ms['sched_lnid'],
                    //         "occ_faculty" =>  $ms['sched_wed_faculty'],
                    //         "occ_subjid" =>  $ms['sched_wed'],
                    //         "occ_day" =>  'Wednesday',
                    //     ]);       
                    // }

                    // if(empty($ms['sched_thurs'])){
                    //     if($ms['sched_thurs_remove'] == true){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->update([
                    //             "occ_thurs_schedid" => null
                    //         ]);

                    //         $s2 = DB::table('def_launch_occupancy_faculty')
                    //         ->where('occ_id','=', $ms['sched_thurs_faculty_occid'])
                    //         ->delete();        
                    //     }
                        
                    // }else{
                    //     // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                    //     if(empty($ms['sched_thurs_mergedto'])){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //             ->where('occ_time','=', $ms['sched_time'])
                    //             ->where('occ_thurs_bid','=', $ms['sched_thurs_bid'])
                    //             ->where('occ_thurs_classrid','=', $ms['sched_thurs_classrid'])
                    //             ->update([
                    //                 "occ_thurs_schedid" =>  $schedid->sched_id
                    //             ]);
                    //     }
                            
                    //     $s2 = DB::table('def_launch_occupancy_faculty')
                    //     ->insert([
                    //         "occ_time" =>  $ms['sched_time'],
                    //         "occ_lnid" =>  $ms['sched_lnid'],
                    //         "occ_faculty" =>  $ms['sched_thurs_faculty'],
                    //         "occ_subjid" =>  $ms['sched_thurs'],
                    //         "occ_day" =>  'Thursday',
                    //     ]);        
                    // }

                    // if(empty($ms['sched_fri'])){
                    //     if($ms['sched_fri_remove'] == true){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->update([
                    //             "occ_fri_schedid" => null,
                    //         ]);

                    //         $s2 = DB::table('def_launch_occupancy_faculty')
                    //         ->where('occ_id','=', $ms['sched_fri_faculty_occid'])
                    //         ->delete();        
                    //     }
                        
                    // }else{
                    //     // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                    //     if(empty($ms['sched_fri_mergedto'])){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //             ->where('occ_time','=', $ms['sched_time'])
                    //             ->where('occ_fri_bid','=', $ms['sched_fri_bid'])
                    //             ->where('occ_fri_classrid','=', $ms['sched_fri_classrid'])
                    //             ->update([
                    //                 "occ_fri_schedid" =>  $schedid->sched_id
                    //             ]);
                    //     }
                        
                    //     $s2 = DB::table('def_launch_occupancy_faculty')
                    //     ->insert([
                    //         "occ_time" =>  $ms['sched_time'],
                    //         "occ_lnid" =>  $ms['sched_lnid'],
                    //         "occ_faculty" =>  $ms['sched_fri_faculty'],
                    //         "occ_subjid" =>  $ms['sched_fri'],
                    //         "occ_day" =>  'Friday',
                    //     ]);       
                    // }

                    // if(empty($ms['sched_sat'])){
                    //     if($ms['sched_sat_remove'] == true){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->update([
                    //             "occ_sat_schedid" => null
                    //         ]);

                    //         $s2 = DB::table('def_launch_occupancy_faculty')
                    //         ->where('occ_id','=', $ms['sched_sat_faculty_occid'])
                    //         ->delete();       
                    //     }
                        
                    // }else{
                    //     // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                    //     if(empty($ms['sched_sat_mergedto'])){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //             ->where('occ_time','=', $ms['sched_time'])
                    //             ->where('occ_sat_bid','=', $ms['sched_sat_bid'])
                    //             ->where('occ_sat_classrid','=', $ms['sched_sat_classrid'])
                    //             ->update([
                    //                 "occ_sat_schedid" =>  $schedid->sched_id
                    //             ]);
                    //     }

                    //     $s2 = DB::table('def_launch_occupancy_faculty')
                    //     ->insert([
                    //         "occ_time" =>  $ms['sched_time'],
                    //         "occ_lnid" =>  $ms['sched_lnid'],
                    //         "occ_faculty" =>  $ms['sched_sat_faculty'],
                    //         "occ_subjid" =>  $ms['sched_sat'],
                    //         "occ_day" =>  'Saturday',
                    //     ]);        
                    // }

                    // if(empty($ms['sched_sun'])){
                    //     if($ms['sched_sun_remove'] == true){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //         ->where('occ_time','=', $ms['sched_time'])
                    //         ->update([
                    //             "occ_sun_schedid" => null
                    //         ]);

                    //         $s2 = DB::table('def_launch_occupancy_faculty')
                    //         ->where('occ_id','=', $ms['sched_sun_faculty_occid'])
                    //         ->delete();       
                    //     }
                        
                    // }else{
                    //     // if may laman yung mergeto dapat di magpalit yung original na nauna sa room and building
                    //     if(empty($ms['sched_sun_mergedto'])){
                    //         $s1 = DB::table('def_launch_occupancy_subjects')
                    //             ->where('occ_time','=', $ms['sched_time'])
                    //             ->where('occ_sun_bid','=', $ms['sched_sun_bid'])
                    //             ->where('occ_sun_classrid','=', $ms['sched_sun_classrid'])
                    //             ->update([
                    //                 "occ_sun_schedid" =>  $schedid->sched_id
                    //             ]);
                    //     }

                    //     $s2 = DB::table('def_launch_occupancy_faculty')
                    //     ->insert([
                    //         "occ_time" =>  $ms['sched_time'],
                    //         "occ_lnid" =>  $ms['sched_lnid'],
                    //         "occ_faculty" =>  $ms['sched_sun_faculty'],
                    //         "occ_subjid" =>  $ms['sched_sun'],
                    //         "occ_day" =>  'Sunday',
                    //     ]);        
                    // }
                }

            }
            
            DB::commit();

            return response()->json([
                'status' => 200,
                'message' => 'Schedule saved successfully'
            ]);

            
        }
        catch (\Exception $ex) {

            DB::rollBack();

            return response()->json([
                'error' => $ex->getMessage(),
                'line' => $ex->getLine(),
                'file' => $ex->getFile()
            ], 500);
        }
    }

    public function getMergedClass($schedid, $day)
    {
        try{
            switch($day){
                case 'Monday':
                    $mergedclass = DB::table('def_launch_schedule')
                        ->where('sched_mon_mergedto', '=', $schedid)
                        ->where('sched_status', '=', 1)
                        ->get();
                    return $mergedclass;
                    break;
                case 'Tuesday':
                    $mergedclass = DB::table('def_launch_schedule')
                        ->where('sched_tue_mergedto', '=', $schedid)
                        ->where('sched_status', '=', 1)
                        ->get();
                    return $mergedclass;
                    break;
                case 'Wednesday':
                    $mergedclass = DB::table('def_launch_schedule')
                        ->where('sched_wed_mergedto', '=', $schedid)
                        ->where('sched_status', '=', 1)
                        ->get();
                    return $mergedclass;
                    break;
                case 'Thursday':
                    $mergedclass = DB::table('def_launch_schedule')
                        ->where('sched_thurs_mergedto', '=', $schedid)
                        ->where('sched_status', '=', 1)
                        ->get();
                    return $mergedclass;
                    break;
                case 'Friday':
                    $mergedclass = DB::table('def_launch_schedule')
                        ->where('sched_fri_mergedto', '=', $schedid)
                        ->where('sched_status', '=', 1)
                        ->get();
                    return $mergedclass;
                    break;
                case 'Saturday':
                    $mergedclass = DB::table('def_launch_schedule')
                        ->where('sched_sat_mergedto', '=', $schedid)
                        ->where('sched_status', '=', 1)
                        ->get();
                    return $mergedclass;
                    break;
                case 'Sunday':
                    $mergedclass = DB::table('def_launch_schedule')
                        ->where('sched_sun_mergedto', '=', $schedid)
                        ->where('sched_status', '=', 1)
                        ->get();
                    return $mergedclass;
                    break;
            }
        }
        catch (Exception $ex) {
            return 500;
        }
    }

    public function getSchedule($launchid)
    {
       if(empty($launchid)){
            $schedule = DB::table('def_launch_schedule')
                    ->orderBy('sched_id')
                    ->where('sched_status', '=', 1)
                    ->where('sched_ended', '=', 0)
                    ->get();
            return $schedule; 
       }else{
            $schedule = DB::table('def_launch_schedule')
                    ->orderBy('sched_id')
                    ->where('sched_lnid', '=', $launchid)
                    ->where('sched_status', '=', 1)
                    ->where('sched_ended', '=', 0)
                    ->get();
            return $schedule; 
       }
    }
    

    public function getOccupancyOthers($othersid)
    {

            return $othersid;

    }

    public function getOccupancy($bid, $classrid)
    {
      
            $occupancy = DB::table('def_launch_occupancy_subjects as sched_occ')
            ->leftJoin('def_launch_schedule as mon_sched', 'sched_occ.occ_mon_schedid', '=', 'mon_sched.sched_id') 
            ->leftJoin('def_launch_schedule as tue_sched', 'sched_occ.occ_tue_schedid', '=', 'tue_sched.sched_id') 
            ->leftJoin('def_launch_schedule as wed_sched', 'sched_occ.occ_wed_schedid', '=', 'wed_sched.sched_id') 
            ->leftJoin('def_launch_schedule as thurs_sched', 'sched_occ.occ_thurs_schedid', '=', 'thurs_sched.sched_id') 
            ->leftJoin('def_launch_schedule as fri_sched', 'sched_occ.occ_fri_schedid', '=', 'fri_sched.sched_id') 
            ->leftJoin('def_launch_schedule as sat_sched', 'sched_occ.occ_sat_schedid', '=', 'sat_sched.sched_id') 
            ->leftJoin('def_launch_schedule as sun_sched', 'sched_occ.occ_sun_schedid', '=', 'sun_sched.sched_id') 
                
            ->leftJoin('def_launch as mon_launch', 'mon_sched.sched_lnid', '=', 'mon_launch.ln_id') 
            ->leftJoin('def_section as mon_section', 'mon_launch.ln_section', '=', 'mon_section.sec_id') 
            ->leftJoin('def_gradelvl as mon_gradelvl', 'mon_launch.ln_gradelvl', '=', 'mon_gradelvl.grad_id') 
            ->leftJoin('def_subject as mon_subject', 'mon_sched.sched_mon', '=', 'mon_subject.subj_id') 
            ->leftJoin('def_program as mon_course', 'mon_launch.ln_course', '=', 'mon_course.prog_id') 

            ->leftJoin('def_launch as tue_launch', 'tue_sched.sched_lnid', '=', 'tue_launch.ln_id') 
            ->leftJoin('def_section as tue_section', 'tue_launch.ln_section', '=', 'tue_section.sec_id') 
            ->leftJoin('def_gradelvl as tue_gradelvl', 'tue_launch.ln_gradelvl', '=', 'tue_gradelvl.grad_id') 
            ->leftJoin('def_subject as tue_subject', 'tue_sched.sched_tue', '=', 'tue_subject.subj_id') 
            ->leftJoin('def_program as tue_course', 'tue_launch.ln_course', '=', 'tue_course.prog_id') 
    
            ->leftJoin('def_launch as wed_launch', 'wed_sched.sched_lnid', '=', 'wed_launch.ln_id') 
            ->leftJoin('def_section as wed_section', 'wed_launch.ln_section', '=', 'wed_section.sec_id') 
            ->leftJoin('def_gradelvl as wed_gradelvl', 'wed_launch.ln_gradelvl', '=', 'wed_gradelvl.grad_id') 
            ->leftJoin('def_subject as wed_subject', 'wed_sched.sched_wed', '=', 'wed_subject.subj_id') 
            ->leftJoin('def_program as wed_course', 'wed_launch.ln_course', '=', 'wed_course.prog_id') 
    
            ->leftJoin('def_launch as thurs_launch', 'thurs_sched.sched_lnid', '=', 'thurs_launch.ln_id') 
            ->leftJoin('def_section as thurs_section', 'thurs_launch.ln_section', '=', 'thurs_section.sec_id') 
            ->leftJoin('def_gradelvl as thurs_gradelvl', 'thurs_launch.ln_gradelvl', '=', 'thurs_gradelvl.grad_id') 
            ->leftJoin('def_subject as thurs_subject', 'thurs_sched.sched_thurs', '=', 'thurs_subject.subj_id') 
            ->leftJoin('def_program as thurs_course', 'thurs_launch.ln_course', '=', 'thurs_course.prog_id') 
    
            ->leftJoin('def_launch as fri_launch', 'fri_sched.sched_lnid', '=', 'fri_launch.ln_id') 
            ->leftJoin('def_section as fri_section', 'fri_launch.ln_section', '=', 'fri_section.sec_id') 
            ->leftJoin('def_gradelvl as fri_gradelvl', 'fri_launch.ln_gradelvl', '=', 'fri_gradelvl.grad_id') 
            ->leftJoin('def_subject as fri_subject', 'fri_sched.sched_fri', '=', 'fri_subject.subj_id') 
            ->leftJoin('def_program as fri_course', 'fri_launch.ln_course', '=', 'fri_course.prog_id') 
    
            ->leftJoin('def_launch as sat_launch', 'sat_sched.sched_lnid', '=', 'sat_launch.ln_id') 
            ->leftJoin('def_section as sat_section', 'sat_launch.ln_section', '=', 'sat_section.sec_id') 
            ->leftJoin('def_gradelvl as sat_gradelvl', 'sat_launch.ln_gradelvl', '=', 'sat_gradelvl.grad_id') 
            ->leftJoin('def_subject as sat_subject', 'sat_sched.sched_sat', '=', 'sat_subject.subj_id') 
            ->leftJoin('def_program as sat_course', 'sat_launch.ln_course', '=', 'sat_course.prog_id') 

            ->leftJoin('def_launch as sun_launch', 'sun_sched.sched_lnid', '=', 'sun_launch.ln_id') 
            ->leftJoin('def_section as sun_section', 'sun_launch.ln_section', '=', 'sun_section.sec_id') 
            ->leftJoin('def_gradelvl as sun_gradelvl', 'sun_launch.ln_gradelvl', '=', 'sun_gradelvl.grad_id') 
            ->leftJoin('def_subject as sun_subject', 'sun_sched.sched_sun', '=', 'sun_subject.subj_id') 
            ->leftJoin('def_program as sun_course', 'sun_launch.ln_course', '=', 'sun_course.prog_id') 
        
    
            ->select(  
                'sched_occ.occ_time',

                'mon_sched.sched_lnid as mon_sched_lnid',
                'mon_sched.sched_mon_code as mon_subj_code',
                'mon_subject.subj_name as mon_subj_name',
                'mon_subject.subj_id as mon_subj_id',
                'mon_section.sec_code as mon_sec_code',
                'mon_section.sec_name as mon_sec_name',
                'mon_gradelvl.grad_code as mon_gradelvl_code',
                'mon_gradelvl.grad_name as mon_gradelvl_name',
                'mon_course.prog_id as mon_course_id',
                'mon_course.prog_name as mon_course_name',
                'mon_sched.sched_mon_mergeable',
                'mon_sched.sched_id as mon_sched_id',
                'mon_sched.sched_mon_faculty as mon_sched_faculty',
                 
                'tue_sched.sched_lnid as tue_sched_lnid',
                'tue_sched.sched_tue_code as tue_subj_code',
                'tue_subject.subj_name as tue_subj_name',
                'tue_subject.subj_id as tue_subj_id',
                'tue_section.sec_code as tue_sec_code',
                'tue_section.sec_name as tue_sec_name',
                'tue_gradelvl.grad_code as tue_gradelvl_code',
                'tue_gradelvl.grad_name as tue_gradelvl_name',
                'tue_course.prog_id as tue_course_id',
                'tue_course.prog_name as tue_course_name',
                'tue_sched.sched_tue_mergeable',
                'tue_sched.sched_id as tue_sched_id',
                'tue_sched.sched_tue_faculty as tue_sched_faculty',
                
                'wed_sched.sched_lnid as wed_sched_lnid',
                'wed_sched.sched_wed_code as wed_subj_code',
                'wed_subject.subj_name as wed_subj_name',
                'wed_subject.subj_id as wed_subj_id',
                'wed_section.sec_code as wed_sec_code',
                'wed_section.sec_name as wed_sec_name',
                'wed_gradelvl.grad_code as wed_gradelvl_code',
                'wed_gradelvl.grad_name as wed_gradelvl_name',
                'wed_course.prog_id as wed_course_id',
                'wed_course.prog_name as wed_course_name',
                'wed_sched.sched_wed_mergeable',
                'wed_sched.sched_id as wed_sched_id',
                'wed_sched.sched_wed_faculty as wed_sched_faculty',
    
                'thurs_sched.sched_lnid as thurs_sched_lnid',
                'thurs_sched.sched_thurs_code as thurs_subj_code',
                'thurs_subject.subj_name as thurs_subj_name',
                'thurs_subject.subj_id as thurs_subj_id',
                'thurs_section.sec_code as thurs_sec_code',
                'thurs_section.sec_name as thurs_sec_name',
                'thurs_gradelvl.grad_code as thurs_gradelvl_code',
                'thurs_gradelvl.grad_name as thurs_gradelvl_name',
                'thurs_course.prog_id as thurs_course_id',
                'thurs_course.prog_name as thurs_course_name',
                'thurs_sched.sched_thurs_mergeable',
                'thurs_sched.sched_id as thurs_sched_id',
                'thurs_sched.sched_thurs_faculty as thurs_sched_faculty',
    
                'fri_sched.sched_lnid as fri_sched_lnid',
                'fri_sched.sched_fri_code as fri_subj_code',
                'fri_subject.subj_name as fri_subj_name',
                'fri_subject.subj_id as fri_subj_id',
                'fri_section.sec_code as fri_sec_code',
                'fri_section.sec_name as fri_sec_name',
                'fri_gradelvl.grad_code as fri_gradelvl_code',
                'fri_gradelvl.grad_name as fri_gradelvl_name',
                'fri_course.prog_id as fri_course_id',
                'fri_course.prog_name as fri_course_name',
                'fri_sched.sched_fri_mergeable',
                'fri_sched.sched_id as fri_sched_id',
                'fri_sched.sched_fri_faculty as fri_sched_faculty',
    
                'sat_sched.sched_lnid as sat_sched_lnid',
                'sat_sched.sched_sat_code as sat_subj_code',
                'sat_subject.subj_name as sat_subj_name',
                'sat_subject.subj_id as sat_subj_id',
                'sat_section.sec_code as sat_sec_code',
                'sat_section.sec_name as sat_sec_name',
                'sat_gradelvl.grad_code as sat_gradelvl_code',
                'sat_gradelvl.grad_name as sat_gradelvl_name',
                'sat_course.prog_id as sat_course_id',
                'sat_course.prog_name as sat_course_name',
                'sat_sched.sched_sat_mergeable',
                'sat_sched.sched_id as sat_sched_id',
                'sat_sched.sched_sat_faculty as sat_sched_faculty',

                'sun_sched.sched_lnid as sun_sched_lnid',
                'sun_sched.sched_sun_code as sun_subj_code',
                'sun_subject.subj_name as sun_subj_name',
                'sun_subject.subj_id as sun_subj_id',
                'sun_section.sec_code as sun_sec_code',
                'sun_section.sec_name as sun_sec_name',
                'sun_gradelvl.grad_code as sun_gradelvl_code',
                'sun_gradelvl.grad_name as sun_gradelvl_name',
                'sun_course.prog_id as sun_course_id',
                'sun_course.prog_name as sun_course_name',
                'sun_sched.sched_sun_mergeable',
                'sun_sched.sched_id as sun_sched_id',
                'sun_sched.sched_sun_faculty as sun_sched_faculty',
            )
            ->orderBy('sched_occ.occ_id','ASC')
            ->where('sched_occ.occ_mon_bid', '=', $bid)
            ->where('sched_occ.occ_mon_classrid', '=', $classrid)
            ->where('sched_occ.occ_tue_bid', '=', $bid)
            ->where('sched_occ.occ_tue_classrid', '=', $classrid)
            ->where('sched_occ.occ_wed_bid', '=', $bid)
            ->where('sched_occ.occ_wed_classrid', '=', $classrid)
            ->where('sched_occ.occ_thurs_bid', '=', $bid)
            ->where('sched_occ.occ_thurs_classrid', '=', $classrid)
            ->where('sched_occ.occ_fri_bid', '=', $bid)
            ->where('sched_occ.occ_fri_classrid', '=', $classrid)
            ->where('sched_occ.occ_sat_bid', '=', $bid)
            ->where('sched_occ.occ_sat_classrid', '=', $classrid)
            ->where('sched_occ.occ_sun_bid', '=', $bid)
            ->where('sched_occ.occ_sun_classrid', '=', $classrid)
            ->where('sched_occ.occ_status', '=', 1)
            ->get();
            
            return $occupancy;

    }

    public function addEmployee(Request $request)
    {
        $format1 = substr($request->input('per_firstname'), 0, 2);
        $format2 = substr($request->input('per_middlename'), 0, 2);
        $format3 = substr($request->input('per_lastname'), 0, 2);

        $randomizer = uniqid();

        $load = 'l-' .strtoupper($format1) . strtoupper($format2) . strtoupper($format3) . '-' .  $randomizer;

        try{
            //date time saving last to fix naten
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');
            $primary = DB::table('def_employee')->insert([
                'emp_firstname' => $request->input('emp_firstname'),
                'emp_middlename' => $request->input('emp_middlename'),
                'emp_lastname' => $request->input('emp_lastname'),
                'emp_suffixname' => $request->input('emp_suffixname'),
                'emp_birthday' => $request->input('emp_birthday'),
                'emp_gender' => $request->input('emp_gender'),
                'emp_civilstatus' => $request->input('emp_civilstatus'),
                'emp_contact' => $request->input('emp_contact'),
                'emp_email' => $request->input('emp_email'),
                'emp_lid' => $load,
                'emp_addedby' => $request->input('emp_addedby'),
                'emp_dateadded' =>$date,
            ]);

            return $data = [
                'load' => $load,
                'status' => 204,
            ];
        }
        catch (Exception $ex) {
            return $data = [
                'status' => 500,
            ];
        }
    }
    public function getEmployee($limit, $offset, $fname, $mname, $lname)
    {
        if(($fname == 404)&&($mname == 404)&&($lname == 404)){

            if($limit == 0 && $offset == 0){
                $employee = DB::table('def_employee')
                ->leftJoin('def_department', 'def_employee.emp_depid', '=', 'def_department.dep_id') 
                ->select(  
                    'def_employee.*',
                    'def_department.*',
                )->orderBy('def_employee.emp_lastname','asc')
                ->get();
            }else{
                $employee = DB::table('def_employee')
                ->leftJoin('def_department', 'def_employee.emp_depid', '=', 'def_department.dep_id') 
                ->select(  
                    'def_employee.*',
                    'def_department.*',
                )->orderBy('def_employee.emp_lastname','asc')
                ->limit($limit)
                ->offset($offset)
                ->get();
            }
                          
            $count = DB::table('def_employee')
            ->leftJoin('def_department', 'def_employee.emp_depid', '=', 'def_department.dep_id') 
            ->select(  
                'def_employee.*',
                'def_department.*',
            )->count();
            
        }
        else{
            if($limit == 0 && $offset == 0){
                $employee = DB::table('def_employee')
                        ->leftJoin('def_department', 'def_employee.emp_depid', '=', 'def_department.dep_id') 
                        ->select(  
                            'def_employee.*',
                            'def_department.*',
                        )->orderBy('def_employee.emp_firstname','ASC')
                        ->where('emp_status', '=',  1)
                        ->where(function($query) use ($fname, $mname, $lname) {
                            $query->where('emp_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('emp_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('emp_lastname', 'like',  '%' . $lname .'%');
                        })
                        ->orderBy('def_employee.emp_lastname','asc')
                        ->get();
            }else{
                $employee = DB::table('def_employee')
                        ->leftJoin('def_department', 'def_employee.emp_depid', '=', 'def_department.dep_id') 
                        ->select(  
                            'def_employee.*',
                            'def_department.*',
                        )->orderBy('def_employee.emp_firstname','ASC')
                        ->where('emp_status', '=',  1)
                        ->where(function($query) use ($fname, $mname, $lname) {
                            $query->where('emp_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('emp_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('emp_lastname', 'like',  '%' . $lname .'%');
                        })
                        ->orderBy('def_employee.emp_lastname','asc')
                        ->limit($limit)->offset($offset)
                        ->get();
            }
             
            $count =  DB::table('def_employee')
                        ->leftJoin('def_department', 'def_employee.emp_depid', '=', 'def_department.dep_id') 
                        ->select(  
                            'def_employee.*',
                            'def_department.*',
                        )->orderBy('def_employee.emp_firstname','ASC')
                        ->where('emp_status', '=',  1)
                        ->where(function($query) use ($fname, $mname, $lname) {
                            $query->where('emp_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('emp_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('emp_lastname', 'like',  '%' . $lname .'%');
                        })
                        // ->limit($limit)->offset($offset)
                        ->count();       
        }

        return $data = [
            'data' => $employee,
            'count' => $count,
        ];
    }

    public function updateEmployee(Request $req)
    {
        try{
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');
            $s1 = DB::table('def_employee')
                ->where('emp_id','=', $req['emp_id'])
                ->update([
                    "emp_firstname" => $req['emp_firstname'],
                    "emp_middlename" => $req['emp_middlename'],
                    "emp_lastname" => $req['emp_lastname'],
                    "emp_suffixname" => $req['emp_suffixname'],
                    "emp_birthday" => $req['emp_birthday'],
                    "emp_gender" => $req['emp_gender'],
                    "emp_civilstatus" => $req['emp_civilstatus'],
                    "emp_contact" => $req['emp_contact'],
                    "emp_addedby" =>$req['emp_addedby'],
                    "emp_dateadded" => $date,
                ]);
            
            return $data = [
                'status' => 204,
            ];
        }
        catch (Exception $ex) {
            return $data = [
                'status' => 500,
            ];
        }
        
       
    }

    public function addEmployeeLoad(Request $request)
    {
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');
        try{

            if($request->input('ld_id') == 0){
                $primary = DB::table('def_employee_load')->insert([
                    'ld_empid' => $request->input('ld_empid'),
                    'ld_subjid' => $request->input('ld_subjid'),
                    'ld_addedby' => $request->input('ld_addedby'),
                    'ld_dateadded' => $date
                ]);
                return 204;
            }else{  
                return 204;
            }
        }
        catch (Exception $ex) {
            return 500;
        }
    }

    public function getEmployeeLoad($id)
    {
        if($id == 0){
            $load = DB::table('def_employee_load')
                ->orderBy('def_employee_load.ld_id','ASC')
                ->get();
        }else{
            $load = DB::table('def_employee_load')
                ->orderBy('def_employee_load.ld_id','ASC')
                ->where('def_employee_load.ld_empid', '=' , $id)
                ->get();
        }
        return $load;
       
    }

    public function deleteEmployeeLoad(Request $request)
    {
        $s1 = DB::table('def_employee_load')
        ->where('ld_id','=', $request['ld_id'])
        ->delete();
        return 200; 
       
    }
   
    public function deleteEmployee(Request $request)
    {
        $s1 = DB::table('def_employee')
        ->where('emp_id','=', $request['emp_id'])
        ->delete();

        $s2 = DB::table('users_access') 
            ->where('useracc_id', '=' , $request['emp_id'])
            ->delete();
        return 200; 
       
    }

    public function deleteEnrollment(Request $request)
    {
        try {
            date_default_timezone_set('Asia/Manila');
            $date = now();
            
            if($request->mode == 1){
                DB::beginTransaction();

                DB::table('def_enrollment') 
                ->where('enr_id', $request->enr_id)
                ->delete();

                DB::table('def_milestone')
                    ->where('mi_enrid', $request->enr_id)
                    ->delete();

                DB::table('def_accounts_settlement')
                ->where('acs_enrid', $request->enr_id)
                ->where('acs_status', 1)
                ->update([
                    'acs_status'      => DB::raw('
                        CASE
                            WHEN acs_balance IS NULL AND acs_amount IS NULL THEN 3
                            WHEN acs_balance = 0 THEN 2
                            ELSE 0
                        END
                    '),
                    'acs_balance'     => DB::raw("
                        CASE
                            WHEN acs_balance IS NULL
                            THEN acs_amount
                            ELSE acs_balance
                        END
                    "),
                    'acs_updatedby'   => $request->enr_updatedby,
                    'acs_dateupdated' => $date,
                ]);

                DB::table('def_accounts_student')
                    ->where('soa_enrid', $request->enr_id)
                    ->update([
                        'soa_status'      => 0,
                        'soa_updatedby'   => $request->enr_updatedby,
                        'soa_dateupdated' => $date,
                    ]);

                DB::commit();

                return response()->json([
                    'status'  => 200,
                    'message' => 'Enrollment successfully deleted',
                ]);
            }else{

                DB::beginTransaction();

                DB::table('def_milestone')
                    ->where('mi_enrid', $request->enr_id)
                    ->delete();

                DB::table('def_accounts_settlement')
                    ->where('acs_enrid', $request->enr_id)
                    ->where('acs_status', 1)
                    ->update([
                        'acs_amount'      => 0,
                        'acs_updatedby'   => $request->enr_updatedby,
                        'acs_dateupdated' => $date,
                    ]);

                DB::table('def_accounts_student')
                    ->where('soa_enrid', $request->enr_id)
                    ->delete();

                DB::commit();

                return response()->json([
                    'status'  => 200,
                    'message' => 'Subjects successfully deleted',
                ]);
            }

           

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => 500,
                'message' => $e->getMessage(),
            ]);
        }
    }


    public function getStudentMaster($limit, $offset, $search)
    {
        if($search==204){
            return $search;
        }else{
            return 'test';
        }
    }

    public function getScheduledSubjects($id)
    {

        $scheduled = DB::table('def_launch_schedule')->orderBy('sched_id')
        ->where('sched_lnid','=', $id)
        ->where('sched_status','=', 1)
        ->get();
        return $scheduled; 
    }

    public function getScheduledFaculty()
    {
        $faculty = DB::table('def_employee as employee')
        ->leftJoin('def_launch_faculty as faculty', 'employee.emp_id','=','faculty.lf_empid') 
        // ->leftJoin('def_department as department', 'def_employee.emp_depid', '=', 'def_department.dep_id') 
        ->select(  
            'faculty.*',
            'employee.emp_id',
            'employee.emp_firstname',
            'employee.emp_middlename',
            'employee.emp_lastname',
            'employee.emp_suffixname')

        ->where('employee.emp_status','=', 1)
        ->get();
        return $faculty; 

        // $faculty = DB::table('def_launch_faculty as faculty')
        // ->leftJoin('def_employee as employee', 'faculty.lf_empid', '=', 'employee.emp_id') 
        // // ->leftJoin('def_department as department', 'def_employee.emp_depid', '=', 'def_department.dep_id') 
        // ->select(  
        //     'faculty.*',
        //     'employee.emp_firstname',
        //     'employee.emp_middlename',
        //     'employee.emp_lastname',
        //     'employee.emp_suffixname')

        // ->orderBy('faculty.lf_id')
        // ->where('faculty.lf_status','=', 1)
        // ->get();
        // return $faculty; 
    }

    public function addScheduledFaculty(Request $request)
    {
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d H:i:s');
 
        if(empty($request['lf_id'])){
            try{
                $primary = DB::table('def_launch_faculty')->insert([
                    'lf_empid' => $request->input('lf_empid'),
                    'lf_lnid' => $request->input('lf_lnid'),
                    'lf_subjid' => $request->input('lf_subjid'),
                    'lf_addedby' => $request->input('lf_addedby'),
                    'lf_dateadded' => $date
                ]);
                return $data = [
                    'status' => 204,
                ];
            }
            catch (Exception $ex) {
                return $data = [
                    'status' => 500,
                ];
            }
        }else{
            try{
                $s1 = DB::table('def_launch_faculty')
                    ->where('lf_id','=', $request['lf_id'])
                    ->where('lf_lnid','=', $request['lf_lnid'])
                    ->update([
                        'lf_empid' => $request->input('lf_empid'),
                        'lf_lnid' => $request->input('lf_lnid'),
                        'lf_subjid' => $request->input('lf_subjid'),
                        'lf_updatedby' => $request->input('lf_updatedby'),
                        'lf_dateupdated' => $date
                    ]);
                return $data = [
                    'status' => 204,
                ];
            }
            catch (Exception $ex) {
                return $data = [
                    'status' => 500,
                ];
            }
        }
    }


    public function deleteScheduledFaculty(Request $request)
    {
        $s1 = DB::table('def_launch_faculty')
        ->where('lf_id','=', $request['lf_id'])
        ->where('lf_empid','=', $request['lf_empid'])
        ->delete();
        return 200; 

        // date_default_timezone_set('Asia/Manila');
        // $date = date('Y-m-d H:i:s');

        // $s1 = DB::table('def_launch_faculty')
        // ->where('lf_id','=', $request['lf_id'])
        // ->where('lf_empid','=', $request['lf_empid'])
        // ->where('lf_lnid','=', $request['lf_lnid'])
        // ->update([
        //     'lf_updatedby' => $request->input('lf_updatedby'),
        //     'lf_dateupdated' => $date,
        //     'lf_status' => 0
        // ]);
        // return 200; 
    }

    // public function getFacultyAvailability()
    // {

    //     $availability = DB::table('def_launch_occupancy_faculty')->orderBy('occ_id')
    //     ->get();
    //     return $availability; 
    // }

    public function getFacultyAvailability()
    {

        $availability = DB::table('def_launch_occupancy_faculty as occ')
        ->leftJoin('def_subject as subj', 'occ.occ_subjid', '=', 'subj.subj_id')
        ->leftJoin('def_launch as lch', 'occ.occ_lnid', '=', 'lch.ln_id')
        ->leftJoin('def_employee as emp', 'occ.occ_faculty', '=', 'emp.emp_id')
        ->leftJoin('def_program as prog', 'lch.ln_course', '=', 'prog.prog_id')
        ->leftJoin('def_section as sec', 'lch.ln_section', '=', 'sec.sec_id')
        ->leftJoin('def_gradelvl as grad', 'lch.ln_gradelvl', '=', 'grad.grad_id')
        ->select(  
            'occ.*',
            'subj.subj_code',
            'subj.subj_name',
            'emp.emp_firstname',
            'emp.emp_middlename',
            'emp.emp_lastname',
            'emp.emp_suffixname',
            'prog.prog_name',
            'prog.prog_code',
            'sec.sec_code',
            'sec.sec_name',
            'grad.grad_code',
            'grad.grad_name',
        )
        ->orderBy('occ.occ_id')
        ->get();
        return $availability; 
    }

    
    public function getStudentIdentification($id)
    {
        $identification = DB::table('def_student_identification')
        ->where('ident_personid','=',$id)
        ->first();
        return $identification; 
    }

    public function addStudentIdentification(Request $request)
    {

        try{
            //date time saving last to fix naten
            date_default_timezone_set('Asia/Manila');
            $date = date('Y-m-d H:i:s');

            if($request->input('ident_idno')){
                $primary = DB::table('def_student_identification')
                ->where('ident_idno','=', $request->input('ident_idno'))
                ->update([
                    'ident_personid' => $request->input('ident_personid'),
                    'ident_identification' => $request->input('ident_identification'),
                    'ident_lrn' => $request->input('ident_lrn'),
                    'ident_updatedby' => $request->input('ident_updatedby'),
                    'ident_dateupdated' => $date,
                ]);
            }else{
                $primary = DB::table('def_student_identification')->insert([
                    'ident_personid' => $request->input('ident_personid'),
                    'ident_identification' => $request->input('ident_identification'),
                    'ident_lrn' => $request->input('ident_lrn'),
                    'ident_addedby' => $request->input('ident_addedby'),
                    'ident_dateadded' => $date,
                ]);

            }
            return $data = [
                'status' => 204,
            ];
        }
        catch (Exception $ex) {
            return $data = [
                'status' => 500,
            ];
        }
    }

    public function getArchiveMerge ($id){
        $data = DB::table('server_archive_subjects as sj')
        ->leftJoin('server_archive_persons as sp', 'sj.arc_archiveid', '=', 'sp.arc_subjects') 
        ->select(  
                    'sj.*',
                    'sj.arc_section as arc_section_subj',
                    'sp.arc_section as arc_section_per',
                    'sp.*',
        )
        ->orderBy('sj.arc_takenid')
        ->where('sj.arc_personid','=', $id)
        ->get();

        return $data; 
    }

    public function getAlumniStudents($limit, $offset, $fname, $mname, $lname, $mode)
    {   // 1 means general viewing page
        if($mode == 1){
            $alumni = DB::table('server_archive_persons')->orderBy('arc_id','DESC')
                        ->where('arc_person_status', '=',  1)
                        ->limit($limit)->offset($offset)
                        ->get();
            $count =  DB::table('server_archive_persons')->orderBy('arc_id','DESC')
                        ->where('arc_person_status', '=',  1)
                        // ->limit($limit)->offset($offset)
                        ->count();       
            return $data = [
                'data' => $alumni,
                'count' => $count,
            ];

        }
        // 2 means special search single textbox search
        elseif ($mode == 2){
            if ($fname==404) $fname = '';
            $alumni = DB::table('server_archive_persons')->orderBy('arc_id','DESC')
                        ->where('arc_person_status', '=',  1)
                        ->where(function($query) use ($fname) {
                            $query->orWhere('arc_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('arc_middlename', 'like',  '%' . $fname .'%')
                            ->orWhere('arc_lastname', 'like',  '%' . $fname .'%');
                        })
                        ->get();
            $count =  DB::table('server_archive_persons')->orderBy('arc_id','DESC')
                        ->where('arc_person_status', '=',  1)
                        ->where(function($query) use ($fname) {
                            $query->orWhere('arc_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('arc_middlename', 'like',  '%' . $fname .'%')
                            ->orWhere('arc_lastname', 'like',  '%' . $fname .'%');
                        })
                        // ->limit($limit)->offset($offset)
                        ->count();      
        }
        // 3 for QR search
        elseif ($mode == 3){
            $alumni = DB::table('server_archive_persons')->orderBy('arc_id','DESC')
                        ->where('arc_studentid', '=',  $fname)
                        ->where('arc_person_status', '=',  1)
                        ->get();
            $count = DB::table('server_archive_persons')->orderBy('arc_id','DESC')
                        ->where('arc_studentid', '=',  $fname)
                        ->where('arc_person_status', '=',  1)
                        ->count();
        }
        //custom search with fname mname and lname
        else{
            $alumni = DB::table('server_archive_persons')->orderBy('arc_id','DESC')
                        ->where('arc_person_status', '=',  1)
                        ->where(function($query) use ($fname,$mname,$lname) {
                            $query->orWhere('arc_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('arc_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('arc_lastname', 'like',  '%' . $lname .'%');
                        })
                        ->limit($limit)->offset($offset)
                        ->get();
            $count =  DB::table('server_archive_persons')->orderBy('arc_id','DESC')
                        ->where('arc_person_status', '=',  1)
                        ->where(function($query) use ($fname,$mname,$lname) {
                            $query->orWhere('arc_firstname', 'like',  '%' . $fname .'%')
                            ->orWhere('arc_middlename', 'like',  '%' . $mname .'%')
                            ->orWhere('arc_lastname', 'like',  '%' . $lname .'%');
                        })
                        // ->limit($limit)->offset($offset)
                        ->count();             
        }

        return $data = [
            'data' => $alumni,
            'count' => $count,
        ];
        
    }

    public function getEnrollmentSchedule($curr, $prog, $grad, $cour, $sec, $lnid, $mode, $empid)
    {
       try{
                $schedule = DB::table('def_launch as lch')
                ->leftJoin('def_launch_schedule as lcs', 'lch.ln_id', '=', 'lcs.sched_lnid') 
                ->leftJoin('def_program as prog', 'lch.ln_course', '=', 'prog.prog_id') 
                ->leftJoin('def_gradelvl as grad', 'lch.ln_gradelvl', '=', 'grad.grad_id') 
                ->leftJoin('def_section as sec', 'lch.ln_section', '=', 'sec.sec_id') 
                ->leftJoin('def_classroom as monroom', 'lcs.sched_mon_classrid', '=', 'monroom.classr_id') 
                ->leftJoin('def_classroom as tueroom', 'lcs.sched_tue_classrid', '=', 'tueroom.classr_id') 
                ->leftJoin('def_classroom as wedroom', 'lcs.sched_wed_classrid', '=', 'wedroom.classr_id') 
                ->leftJoin('def_classroom as thursroom', 'lcs.sched_thurs_classrid', '=', 'thursroom.classr_id') 
                ->leftJoin('def_classroom as friroom', 'lcs.sched_fri_classrid', '=', 'friroom.classr_id') 
                ->leftJoin('def_classroom as satroom', 'lcs.sched_sat_classrid', '=', 'satroom.classr_id')
                ->leftJoin('def_classroom as sunroom', 'lcs.sched_sun_classrid', '=', 'sunroom.classr_id')
                ->leftJoin('sett_building as monbuil', 'lcs.sched_mon_bid', '=', 'monbuil.buil_id') 
                ->leftJoin('sett_building as tuebuil', 'lcs.sched_tue_bid', '=', 'tuebuil.buil_id') 
                ->leftJoin('sett_building as wedbuil', 'lcs.sched_wed_bid', '=', 'wedbuil.buil_id') 
                ->leftJoin('sett_building as thursbuil', 'lcs.sched_thurs_bid', '=', 'thursbuil.buil_id') 
                ->leftJoin('sett_building as fribuil', 'lcs.sched_fri_bid', '=', 'fribuil.buil_id') 
                ->leftJoin('sett_building as satbuil', 'lcs.sched_sat_bid', '=', 'satbuil.buil_id') 
                ->leftJoin('sett_building as sunbuil', 'lcs.sched_sun_bid', '=', 'sunbuil.buil_id') 

                ->leftJoin('def_launch_faculty as monfaculty', function($join) {
                    $join->on('lcs.sched_lnid', '=', 'monfaculty.lf_lnid');
                    $join->on('lcs.sched_mon', '=', 'monfaculty.lf_subjid'); // this adds an AND condition 
                })
                ->leftJoin('def_employee as monemp', 'monfaculty.lf_empid', '=', 'monemp.emp_id') 
                ->leftJoin('def_launch_occupancy_faculty as mon_sched_day', function($join) {
                    $join->on('monfaculty.lf_lnid', '=', 'mon_sched_day.occ_lnid');
                    $join->on('monfaculty.lf_subjid', '=', 'mon_sched_day.occ_subjid');
                    $join->on('monfaculty.lf_empid', '=', 'mon_sched_day.occ_faculty');
                    $join->on('lcs.sched_time', '=', 'mon_sched_day.occ_time'); // this adds an AND condition 
                })

                ->leftJoin('def_launch_faculty as tuefaculty', function($join) {
                    $join->on('lcs.sched_lnid', '=', 'tuefaculty.lf_lnid');
                    $join->on('lcs.sched_tue', '=', 'tuefaculty.lf_subjid'); // this adds an AND condition 
                })
                ->leftJoin('def_employee as tueemp', 'tuefaculty.lf_empid', '=', 'tueemp.emp_id') 
                ->leftJoin('def_launch_occupancy_faculty as tue_sched_day', function($join) {
                    $join->on('tuefaculty.lf_lnid', '=', 'tue_sched_day.occ_lnid');
                    $join->on('tuefaculty.lf_subjid', '=', 'tue_sched_day.occ_subjid');
                    $join->on('tuefaculty.lf_empid', '=', 'tue_sched_day.occ_faculty');
                    $join->on('lcs.sched_time', '=', 'tue_sched_day.occ_time'); // this adds an AND condition 
                })

                ->leftJoin('def_launch_faculty as wedfaculty', function($join) {
                    $join->on('lcs.sched_lnid', '=', 'wedfaculty.lf_lnid');
                    $join->on('lcs.sched_wed', '=', 'wedfaculty.lf_subjid'); // this adds an AND condition 
                })
                ->leftJoin('def_employee as wedemp', 'wedfaculty.lf_empid', '=', 'wedemp.emp_id') 
                ->leftJoin('def_launch_occupancy_faculty as wed_sched_day', function($join) {
                    $join->on('wedfaculty.lf_lnid', '=', 'wed_sched_day.occ_lnid');
                    $join->on('wedfaculty.lf_subjid', '=', 'wed_sched_day.occ_subjid');
                    $join->on('wedfaculty.lf_empid', '=', 'wed_sched_day.occ_faculty');
                    $join->on('lcs.sched_time', '=', 'wed_sched_day.occ_time'); // this adds an AND condition 
                })

                ->leftJoin('def_launch_faculty as thursfaculty', function($join) {
                    $join->on('lcs.sched_lnid', '=', 'thursfaculty.lf_lnid');
                    $join->on('lcs.sched_thurs', '=', 'thursfaculty.lf_subjid'); // this adds an AND condition 
                })
                ->leftJoin('def_employee as thursemp', 'thursfaculty.lf_empid', '=', 'thursemp.emp_id') 
                ->leftJoin('def_launch_occupancy_faculty as thurs_sched_day', function($join) {
                    $join->on('thursfaculty.lf_lnid', '=', 'thurs_sched_day.occ_lnid');
                    $join->on('thursfaculty.lf_subjid', '=', 'thurs_sched_day.occ_subjid');
                    $join->on('thursfaculty.lf_empid', '=', 'thurs_sched_day.occ_faculty');
                    $join->on('lcs.sched_time', '=', 'thurs_sched_day.occ_time'); // this adds an AND condition 
                })

                ->leftJoin('def_launch_faculty as frifaculty', function($join) {
                    $join->on('lcs.sched_lnid', '=', 'frifaculty.lf_lnid');
                    $join->on('lcs.sched_fri', '=', 'frifaculty.lf_subjid'); // this adds an AND condition 
                })
                ->leftJoin('def_employee as friemp', 'frifaculty.lf_empid', '=', 'friemp.emp_id') 
                ->leftJoin('def_launch_occupancy_faculty as fri_sched_day', function($join) {
                    $join->on('frifaculty.lf_lnid', '=', 'fri_sched_day.occ_lnid');
                    $join->on('frifaculty.lf_subjid', '=', 'fri_sched_day.occ_subjid');
                    $join->on('frifaculty.lf_empid', '=', 'fri_sched_day.occ_faculty');
                    $join->on('lcs.sched_time', '=', 'fri_sched_day.occ_time'); // this adds an AND condition 
                })

                ->leftJoin('def_launch_faculty as satfaculty', function($join) {
                    $join->on('lcs.sched_lnid', '=', 'satfaculty.lf_lnid');
                    $join->on('lcs.sched_sat', '=', 'satfaculty.lf_subjid'); // this adds an AND condition 
                })
                ->leftJoin('def_employee as satemp', 'satfaculty.lf_empid', '=', 'satemp.emp_id') 
                ->leftJoin('def_launch_occupancy_faculty as sat_sched_day', function($join) {
                    $join->on('satfaculty.lf_lnid', '=', 'sat_sched_day.occ_lnid');
                    $join->on('satfaculty.lf_subjid', '=', 'sat_sched_day.occ_subjid');
                    $join->on('satfaculty.lf_empid', '=', 'sat_sched_day.occ_faculty');
                    $join->on('lcs.sched_time', '=', 'sat_sched_day.occ_time'); // this adds an AND condition 
                })

                ->leftJoin('def_launch_faculty as sunfaculty', function($join) {
                    $join->on('lcs.sched_lnid', '=', 'sunfaculty.lf_lnid');
                    $join->on('lcs.sched_sun', '=', 'sunfaculty.lf_subjid'); // this adds an AND condition 
                })
                ->leftJoin('def_employee as sunemp', 'sunfaculty.lf_empid', '=', 'sunemp.emp_id') 
                ->leftJoin('def_launch_occupancy_faculty as sun_sched_day', function($join) {
                    $join->on('sunfaculty.lf_lnid', '=', 'sun_sched_day.occ_lnid');
                    $join->on('sunfaculty.lf_subjid', '=', 'sun_sched_day.occ_subjid');
                    $join->on('sunfaculty.lf_empid', '=', 'sun_sched_day.occ_faculty');
                    $join->on('lcs.sched_time', '=', 'sun_sched_day.occ_time'); // this adds an AND condition 
                })

                ->when($mode === 'faculty', function ($query) use ($empid) {
                    $query->where(function ($q) use ($empid) {
                        $q->where('monfaculty.lf_empid', $empid)
                        ->orWhere('tuefaculty.lf_empid', $empid)
                        ->orWhere('wedfaculty.lf_empid', $empid)
                        ->orWhere('thursfaculty.lf_empid', $empid)
                        ->orWhere('frifaculty.lf_empid', $empid)
                        ->orWhere('satfaculty.lf_empid', $empid)
                        ->orWhere('sunfaculty.lf_empid', $empid);
                    });
                })

                ->when($mode === 'schedule', function ($query) use ($cour, $grad, $curr, $lnid) {
                    $query->where('lch.ln_course', $cour)
                        ->where('lch.ln_gradelvl', $grad)
                        ->where('lch.ln_curriculum', $curr)
                        ->where('lch.ln_id', $lnid);
                })

                ->select(  
                    'lch.*',
                    'lcs.*',
                    'prog.prog_code',
                    'grad.grad_name',
                    'sec.sec_name',
                    'monroom.classr_id as mon_room_id',
                    'monroom.classr_name as mon_room_name',
                    'tueroom.classr_id as tue_room_id',
                    'tueroom.classr_name as tue_room_name',
                    'wedroom.classr_id as wed_room_id',
                    'wedroom.classr_name as wed_room_name',
                    'thursroom.classr_id as thurs_room_id',
                    'thursroom.classr_name as thurs_room_name',
                    'friroom.classr_id as fri_room_id',
                    'friroom.classr_name as fri_room_name',
                    'satroom.classr_id as sat_room_id',
                    'satroom.classr_name as sat_room_name',
                    'sunroom.classr_id as sun_room_id',
                    'sunroom.classr_name as sun_room_name',
                    'monbuil.buil_id as mon_buil_id',
                    'monbuil.buil_name as mon_buil_name',
                    'tuebuil.buil_id as tue_buil_id',
                    'tuebuil.buil_name as tue_buil_name',
                    'wedbuil.buil_id as wed_buil_id',
                    'wedbuil.buil_name as wed_buil_name',
                    'thursbuil.buil_id as thurs_buil_id',
                    'thursbuil.buil_name as thurs_buil_name',
                    'fribuil.buil_id as fri_buil_id',
                    'fribuil.buil_name as fri_buil_name',
                    'satbuil.buil_id as sat_buil_id',
                    'satbuil.buil_name as sat_buil_name',
                    'sunbuil.buil_id as sun_buil_id',
                    'sunbuil.buil_name as sun_buil_name',
                    'monfaculty.lf_empid as mon_faculty',
                    'tuefaculty.lf_empid as tue_faculty',
                    'wedfaculty.lf_empid as wed_faculty',
                    'thursfaculty.lf_empid as thurs_faculty',
                    'frifaculty.lf_empid as fri_faculty',
                    'satfaculty.lf_empid as sat_faculty',
                    'sunfaculty.lf_empid as sun_faculty',
                    'monemp.emp_firstname as mon_faculty_firstname',
                    'monemp.emp_middlename as mon_faculty_middlename',
                    'monemp.emp_lastname as mon_faculty_lastname',
                    'monemp.emp_suffixname as mon_faculty_suffixname',
                    'tueemp.emp_firstname as tue_faculty_firstname',
                    'tueemp.emp_middlename as tue_faculty_middlename',
                    'tueemp.emp_lastname as tue_faculty_lastname',
                    'tueemp.emp_suffixname as tue_faculty_suffixname',
                    'wedemp.emp_firstname as wed_faculty_firstname',
                    'wedemp.emp_middlename as wed_faculty_middlename',
                    'wedemp.emp_lastname as wed_faculty_lastname',
                    'wedemp.emp_suffixname as wed_faculty_suffixname',
                    'thursemp.emp_firstname as thurs_faculty_firstname',
                    'thursemp.emp_middlename as thurs_faculty_middlename',
                    'thursemp.emp_lastname as thurs_faculty_lastname',
                    'thursemp.emp_suffixname as thurs_faculty_suffixname',
                    'friemp.emp_firstname as fri_faculty_firstname',
                    'friemp.emp_middlename as fri_faculty_middlename',
                    'friemp.emp_lastname as fri_faculty_lastname',
                    'friemp.emp_suffixname as fri_faculty_suffixname',
                    'satemp.emp_firstname as sat_faculty_firstname',
                    'satemp.emp_middlename as sat_faculty_middlename',
                    'satemp.emp_lastname as sat_faculty_lastname',
                    'satemp.emp_suffixname as sat_faculty_suffixname',
                    'sunemp.emp_firstname as sun_faculty_firstname',
                    'sunemp.emp_middlename as sun_faculty_middlename',
                    'sunemp.emp_lastname as sun_faculty_lastname',
                    'sunemp.emp_suffixname as sun_faculty_suffixname',
                    // 'mon_sched_day.occ_day as occ_mon',
                    // 'tue_sched_day.occ_day as occ_tue',
                    // 'wed_sched_day.occ_day as occ_wed',
                    // 'thurs_sched_day.occ_day as occ_thurs',
                    // 'fri_sched_day.occ_day as occ_fri',
                    // 'sat_sched_day.occ_day as occ_sat'
                   
                )
                
                ->orderBy('lcs.sched_id','asc')
                ->orderBy('lcs.sched_time','asc')
                ->orderBy('lcs.sched_mon' ,'desc')
                ->orderBy('lcs.sched_tue' ,'desc')
                ->orderBy('lcs.sched_wed' ,'desc')
                ->orderBy('lcs.sched_thurs' ,'desc')
                ->orderBy('lcs.sched_fri' ,'desc')
                ->orderBy('lcs.sched_sat' ,'desc')
                ->orderBy('lcs.sched_sun' ,'desc')
                ->distinct()
                ->get();

                return $data = [
                    'data' => $schedule,
                    'status' => 204,
                    'lnid' => $lnid,
                    'curriculum' => $curr,
                    'dtype' => $prog,
                    'gradelvl' => $grad,
                    'course' => $cour,
                ];
        }
        catch (\Exception $ex) {
            return response()->json([
                'status' => 500,
                'message' => $ex->getMessage(),
                'line' => $ex->getLine(),
                'file' => $ex->getFile(),
            ], 500);
        }

    }

    public function getTotalEnrollees()
    {
        $gradelvl = DB::table('def_gradelvl')
            ->where('grad_status', 1)
            ->get();

        foreach ($gradelvl as $grade) {

            $grade->total_enrollees = DB::table('def_enrollment')
                ->where('enr_status', 1)
                ->where('enr_gradelvl', $grade->grad_id)
                ->count();
        }

        return $gradelvl;
    }

    public function getEnrolleeID(Request $params)
    {
        $enrollment = DB::table('def_enrollment')
            ->where('enr_personid', $params->per_id)
            ->get();

        return $enrollment;
    }
    
    
}