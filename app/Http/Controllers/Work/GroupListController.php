<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Work;
use App\WorkOther;
use App\Group;
use App\Affiliation;
use Illuminate\Http\Request;
use \Carbon\Carbon;
use App\Libs\HolidayDateTime;

class GroupListController extends Controller
{
  /**
    * Create a new controller instance.
    *
    * @return void
    */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
    * Show the application dashboard.
    *
    * @return \Illuminate\Http\Response
    */
    public function index(Request $request)
    {
      $now = Carbon::now('Asia/Tokyo');
      $affiliation = Affiliation::where('user_id', \Auth::user()->id)
                  ->where('applystart_at','<=',$now->format('Y/m/d'))
                  ->where('applyend_at','>=',$now->format('Y/m/d'))->first();

      if( is_null($request->get('period')) &&
        Carbon::now('Asia/Tokyo')->format('d') < $affiliation->group->monthstart ){
          $period = Carbon::now('Asia/Tokyo')->format('Y年m月');
      }else if( is_null($request->get('period')) ){
          $period = Carbon::now('Asia/Tokyo')->addMonths(1)->format('Y年m月');
      }else{
          $period = $request->get('period');
      }

      $p = str_replace("年","/",$period);
      $p = str_replace("月","/",$p);
      $works = array();
      $dates = array();
      $date_cnts = [ 'month1'=>0,'month2'=>0];
      $gokei = ['date'=>0,'worktime'=>0,'predeterminedtime'=>0,'overtime'=>0,'nighttime'=>0,'holidaytime'=>0];
      $now_end = Carbon::parse($p.$affiliation->group->monthstart);
      $keydate = Carbon::parse($p.$affiliation->group->monthstart)->subMonths(1);

      //同一グループユーザ取得
      $affiliations = Affiliation::where('group_id', $affiliation->group_id)
                  ->where('applystart_at','<=',$now->format('Y/m/d'))
                  ->where('applyend_at','>=',$now->format('Y/m/d'))
                  ->orderBy('affiliations.employee_no','asc')->get();

      //表示日付取得
      while(1)
      {
        if($now_end->eq($keydate)){break;}
        if($now_end->format('m') == $keydate->format('m'))
          $date_cnts['month2']++;
        else
          $date_cnts['month1']++;
        array_push($dates,$keydate->copy());
        $keydate->addDay(1);
      }

      foreach ($affiliations as $as)
      {
        $datas = array();
        array_push($datas,$as->user_id);
        array_push($datas,$as->user->name);
        foreach($dates as $d)
        {
          $work = work::where('user_id', $as->user_id)
            ->where('date_at',$d)->first();
          if(count($work) != 0)
          {
            array_push($datas,date_formatA($work->attendance_at,"G:i")  ."<br>"
              .wdate_nextDay($d,$work->leaving_at) .date_formatA($work->leaving_at,"G:i"));
          }else {
            array_push($datas,"");
          }
        }
        array_push($works,$datas);
      }
      return view('work/list',compact('period','works','dates','date_cnts'));
    }

    /**
    * Show the application dashboard.
    *
    * @return \Illuminate\Http\Response
    */
    public function store(Request $request)
    {
        $now = Carbon::now('Asia/Tokyo');
        $affiliation = Affiliation::where('user_id', \Auth::user()->id)
                  ->where('applystart_at','<=',$now->format('Y/m/d'))
                  ->where('applyend_at','>=',$now->format('Y/m/d'))->first();

        if( is_null($request->get('period')) &&
          Carbon::now('Asia/Tokyo')->format('d') < $affiliation->group->monthstart ){
             $period = Carbon::now('Asia/Tokyo')->format('Y年m月');
        }else if( is_null($request->get('period')) ){
          $period = Carbon::now('Asia/Tokyo')->addMonths(1)->format('Y年m月');
        }else{
          $period = $request->get('period');
      }

      $p = str_replace("年","/",$period);
      $p = str_replace("月","/",$p);
      $works = array();
      $dates = [ 'employee_no'=>"",'date'=>"",'attendance_at'=>"",'leaving_at'=>"" ];
      $date_cnts = [ 'month1'=>0,'month2'=>0];
      $now_end = Carbon::parse($p.$affiliation->group->monthstart);
      $keydate = Carbon::parse($p.$affiliation->group->monthstart)->subMonths(1);

      //同一グループユーザ取得
      $affiliations = Affiliation::where('group_id', $affiliation->group_id)
                  ->where('applystart_at','<=',$now->format('Y/m/d'))
                  ->where('applyend_at','>=',$now->format('Y/m/d'))
                  ->orderBy('affiliations.employee_no','asc')->get();

      //表示日付取得
      while(1)
      {
        if($now_end->eq($keydate)){break;}
        if($now_end->format('m') == $keydate->format('m'))
          $date_cnts['month2']++;
        else
          $date_cnts['month1']++;
        array_push($dates,$keydate->copy());
        $keydate->addDay(1);
      }

      foreach ($affiliations as $as)
      {
        $datas['employee_no'] = $as->employee_no;
        foreach($dates as $d)
        {
          $work = work::where('user_id', $as->user_id)
            ->where('date_at',$d)->first();

          if(count($work) != 0)
          {
            $datas['date'] = date_formatA($work->date_at,"Y/m/d");
            $datas['attendance_at'] = date_formatA($work->attendance_at,"G:i");
            $datas['leaving_at'] = date_formatA($work->leaving_at,"G:i");
            array_push($works,$datas);
          }
        }
      }
      if($request->get('csv') == 'csv')
      {
          $export_csv_title = array( "社員番号","日付", "出勤", "退勤");
          $stream = fopen('php://temp', 'w');
          fputcsv($stream, $export_csv_title);

          foreach ($works as $wk) {
            fputcsv($stream, $wk);
          }
          $headers = array(
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=".substr($p,0,4).substr($p,5,2) ."yayoi.csv");
          rewind($stream);
          $csv = mb_convert_encoding(str_replace(PHP_EOL, "\r\n",
            stream_get_contents($stream)), 'SJIS', 'UTF-8');
          return \Response::make($csv, 200, $headers);
        }
        return $this->index($request);
    }
}
