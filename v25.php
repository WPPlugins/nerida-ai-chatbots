<?php
if(!defined('ABSPATH'))exit;
final class NERIDANORA_V25 {
 static function icons(){return array('instagram'=>'Instagram','facebook'=>'Facebook','linkedin'=>'LinkedIn','youtube'=>'YouTube','x-twitter'=>'X / Twitter','telegram'=>'Telegram','discord'=>'Discord','tiktok'=>'TikTok','pinterest'=>'Pinterest','snapchat'=>'Snapchat','reddit'=>'Reddit','threads'=>'Threads','github'=>'GitHub','facebook-messenger'=>'Facebook Messenger','signal'=>'Signal','phone-volume'=>'Phone Volume','phone-flip'=>'Phone Flip','mobile-screen'=>'Mobile Screen','envelope-open'=>'Envelope Open','at-sign'=>'At Sign','comment-dots'=>'Comment Dots','calendar-check'=>'Calendar Check','location-dot'=>'Location Dot','headset-solid'=>'Headset Solid','video-call'=>'Video Call','paper-plane'=>'Paper Plane');}
 static function icon($id){static $icons=null;if($icons===null)$icons=json_decode(file_get_contents(__DIR__.'/assets/icon-library.json'),true);return $icons[$id]??'';}
 static function compact($messages){if(count($messages)<=7)return $messages;$recent=array_slice($messages,-7);while(count($recent)>1&&$recent[0]['role']==='assistant')array_shift($recent);return $recent;}
 static function reference($text,$messages,$budget){
  $text=trim((string)$text);$budget=max(0,(int)$budget);if(!$budget||$text==='')return '';if(strlen($text)<=$budget)return $text;
  $chunks=[];while($text!==''){$part=NERIDANORA_Security::truncate($text,min(1200,$budget));if($part==='')break;if(strlen($part)<strlen($text)){$cut=max((int)strrpos($part,"\n"),(int)strrpos($part,' '));if($cut>300)$part=substr($part,0,$cut);}$chunks[]=$part;$text=ltrim(substr($text,strlen($part)));}
  $q=implode(' ',array_column(array_slice($messages,-3),'content'));$lower=static function($s){return function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower($s);};preg_match_all('/[\p{L}\p{N}]{3,}/u',$lower($q),$m);$words=array_slice(array_values(array_unique(array_diff($m[0]??[],['the','and','what','how','you','your','can','about','tell','please','this','that','with','for','are','was','have','from']))),0,50);
  $rank=[];foreach($chunks as $i=>$c){$score=0;$c=$lower($c);foreach($words as $w)if(strpos($c,$w)!==false)$score++;$rank[$i]=$score;}arsort($rank,SORT_NUMERIC);$selected=[];$used=0;foreach($rank as $i=>$score){$left=$budget-$used-2;if($left<40)break;$part=NERIDANORA_Security::truncate($chunks[$i],$left);if($part==='')continue;$selected[$i]=$part;$used+=strlen($part)+2;}ksort($selected);return implode("\n\n",$selected);
 }
}
