<?php
if(!defined('ABSPATH'))exit;
final class NERIDANORA_Fonts {
 static function init(){add_action('wp_ajax_neridanora_fonts',[__CLASS__,'catalog']);add_action('admin_post_neridanora_asset_permissions',[__CLASS__,'save_assets']);add_action('wp_ajax_neridanora_asset_permissions',[__CLASS__,'save_assets_ajax']);}
 const BRAND_CACHE = 'neridanora_brand_font_cache_v1';

 /** Brand fonts are stored as validated data, not remote CSS or executable code. */
 static function brand_faces() {
  $stored=get_option(self::BRAND_CACHE,[]);$faces=[];
  if(!is_array($stored))return [];
  foreach(array_slice($stored,0,8) as $row){
   if(!is_array($row)||!in_array($row['family']??'', ['Instrument Sans','Instrument Serif'],true))continue;
   $weight=$row['weight']??'';$range=$row['range']??'';$data=$row['data']??'';
   if(!is_string($weight)||!preg_match('/\A(?:400|500|600|700|400 700)\z/D',$weight)||!is_string($range)||strlen($range)>1200||($range!==''&&!preg_match('/\AU\+[0-9A-F?]+(?:-[0-9A-F]+)?(?:,\s*U\+[0-9A-F?]+(?:-[0-9A-F]+)?)*\z/iD',$range)))continue;
   if(!is_string($data)||strlen($data)>400000)continue;
   $bytes=base64_decode($data,true);if(!self::valid_font($bytes))continue;
   $faces[]=['family'=>$row['family'],'weight'=>$weight,'range'=>$range,'data'=>base64_encode($bytes)];
  }
  return $faces;
 }
 static function valid_font($bytes){if(!is_string($bytes)||strlen($bytes)<48||strlen($bytes)>300000||substr($bytes,0,4)!=='wOF2')return false;$header=unpack('Nlength/ntables/nreserved/Nexpanded/Ncompressed',substr($bytes,8,16));return $header['length']===strlen($bytes)&&$header['tables']>=1&&$header['tables']<=256&&$header['reserved']===0&&$header['expanded']>=12&&$header['expanded']<=8388608&&$header['compressed']>=1&&$header['compressed']<=strlen($bytes)-48;}
 static function bundled(){return is_readable(__DIR__.'/assets/fonts/InstrumentSans.woff2')&&is_readable(__DIR__.'/assets/fonts/InstrumentSerif.woff2')&&is_readable(__DIR__.'/assets/fonts/InstrumentSans-OFL.txt')&&is_readable(__DIR__.'/assets/fonts/InstrumentSerif-OFL.txt');}
 static function brand_ready(){return self::bundled()||count(array_unique(array_column(self::brand_faces(),'family')))===2;}
 static function brand_css(){
  if(self::bundled())return '@font-face{font-family:"Instrument Sans";font-style:normal;font-weight:400 700;font-display:swap;src:url("'.esc_url_raw(plugins_url('assets/fonts/InstrumentSans.woff2',__FILE__)).'") format("woff2")}@font-face{font-family:"Instrument Serif";font-style:normal;font-weight:400;font-display:swap;src:url("'.esc_url_raw(plugins_url('assets/fonts/InstrumentSerif.woff2',__FILE__)).'") format("woff2")}';
  $faces=self::brand_faces();if(count(array_unique(array_column($faces,'family')))!==2)return '';
  $css='';foreach($faces as $row){$css.='@font-face{font-family:"'.$row['family'].'";font-style:normal;font-weight:'.$row['weight'].';font-display:swap;src:url(data:font/woff2;base64,'.$row['data'].') format("woff2");'.($row['range']!==''?'unicode-range:'.$row['range'].';':'').'}';}return $css;
 }
 static function save_assets(){
  if(!current_user_can('manage_options'))wp_die('Permission denied','',['response'=>403]);
  check_admin_referer('neridanora_asset_permissions');
  $settings=['ai'=>NERIDANORA_Security::allowed('ai'),'images'=>NERIDANORA_Security::allowed('images')];
  foreach(['fonts'] as $kind)$settings[$kind]=isset($_POST[$kind])&&is_string($_POST[$kind])&&sanitize_text_field(wp_unslash($_POST[$kind]))==='1';
  update_option(NERIDANORA_Security::CONSENT,$settings,false);
  update_option('neridanora_asset_choice_v1',1,false);
  $args=['page'=>'neridanora-studio'];$tab=sanitize_key(is_string($_POST['return_tab']??null)?wp_unslash($_POST['return_tab']):'');$edit=sanitize_key(is_string($_POST['return_edit']??null)?wp_unslash($_POST['return_edit']):'');
  if(in_array($tab,['bots','providers','privacy','usage','logs'],true))$args['tab']=$tab;if($edit!==''&&strlen($edit)<=64)$args['edit']=$edit;
  wp_safe_redirect(add_query_arg($args,admin_url('admin.php')));exit;
 }
 static function save_assets_ajax(){
  if(!current_user_can('manage_options'))wp_send_json_error('Permission denied',403);
  check_ajax_referer('neridanora_asset_permissions','_wpnonce');
  $settings=['ai'=>NERIDANORA_Security::allowed('ai'),'images'=>NERIDANORA_Security::allowed('images'),'fonts'=>isset($_POST['fonts'])&&is_string($_POST['fonts'])&&sanitize_text_field(wp_unslash($_POST['fonts']))==='1'];
  update_option(NERIDANORA_Security::CONSENT,$settings,false);
  if(NERIDANORA_Security::allowed('fonts')!==$settings['fonts'])wp_send_json_error('Unable to save font permissions.',500);
  update_option('neridanora_asset_choice_v1',1,false);wp_send_json_success(['allowed'=>$settings['fonts']]);
 }
 static function asset_controls(){
  
  ?><div class="neridanora-asset-tools"><small><?php echo esc_html(self::brand_ready()?'Local brand fonts ready':'Local brand fonts unavailable; reinstall the plugin');?></small><button type="button" class="neridanora-secondary" data-neridanora-assets-open>Font permissions</button></div>
  <dialog class="neridanora-asset-dialog" id="neridanora-asset-dialog" aria-labelledby="neridanora-asset-title" data-auto="<?php echo get_option('neridanora_asset_choice_v1')?'0':'1';?>">
  <h2 id="neridanora-asset-title">Your typography, your choice.</h2><p>Choose whether Nerida AI Chatbots can connect to Google Fonts. Default Instrument fonts are bundled locally. Nothing is enabled until you save. You can change these choices at any time.</p>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php'));?>">
  <input type="hidden" name="action" value="neridanora_asset_permissions"><?php wp_nonce_field('neridanora_asset_permissions');?>
  <input type="hidden" name="return_tab" value="<?php echo esc_attr(NERIDANORA_Security::admin_query('tab'));?>"><input type="hidden" name="return_edit" value="<?php echo esc_attr(NERIDANORA_Security::admin_query('edit'));?>">
  <label class="neridanora-toggle"><input type="checkbox" name="fonts" value="1" <?php checked(NERIDANORA_Security::allowed('fonts'));?>> Allow optional external Google Fonts and catalog</label><small>Google may receive browser IP addresses when external fonts are used. Strict privacy modes block remote frontend fonts.</small>
  <p><a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google privacy policy</a></p>
  <p class="neridanora-asset-status" role="status"></p><div class="neridanora-asset-actions"><button class="neridanora-primary" type="submit">Save choices</button><button class="neridanora-secondary" type="button" data-neridanora-assets-close>Not now</button></div></form></dialog><?php
 }
 static function builtins(){return ['gf:Instrument Sans'=>'Instrument Sans (local)','gf:Instrument Serif'=>'Instrument Serif (local)','system'=>'System sans','serif'=>'Editorial serif','mono'=>'Monospace','rounded'=>'Rounded sans','inherit'=>'Website font'];}
 static function validate($v){if(!is_string($v))return 'system';if(isset(self::builtins()[$v]))return $v;return preg_match('/\Agf:[A-Za-z0-9][A-Za-z0-9 .+\-]{0,99}\z/D',$v)?$v:'system';}
 static function stack($v,$builtin){$v=self::validate($v);return isset($builtin[$v])?$builtin[$v]:($v==='gf:Instrument Serif'?'"Instrument Serif",Georgia,serif':'"'.substr($v,3).'",system-ui,sans-serif');}
 static function field($v){$v=self::validate($v);$opts=self::builtins();if(strpos($v,'gf:')===0&&!isset($opts[$v]))$opts[$v]=substr($v,3);NERIDANORA_Studio::select(['font'=>$v],'font','Typeface',$opts);}
 static function fallback(){return ['ABeeZee','Abril Fatface','Alegreya','Alegreya Sans','Aleo','Alex Brush','Alfa Slab One','Amatic SC','Anton','Archivo','Archivo Black','Arimo','Arvo','Asap','Assistant','Barlow','Barlow Condensed','Bebas Neue','Bitter','Bodoni Moda','Bricolage Grotesque','Cabin','Cairo','Cardo','Catamaran','Caveat','Chivo','Comfortaa','Cormorant','Cormorant Garamond','Crimson Pro','Crimson Text','DM Mono','DM Sans','DM Serif Display','Dancing Script','Domine','EB Garamond','Epilogue','Exo 2','Figtree','Fira Code','Fira Sans','Fraunces','Geist','Geist Mono','Great Vibes','Heebo','Hind','IBM Plex Mono','IBM Plex Sans','IBM Plex Serif','Inconsolata','Instrument Sans','Instrument Serif','Inter','Inter Tight','Josefin Sans','Jost','Karla','Lato','Lexend','Libre Baskerville','Libre Franklin','Literata','Lobster','Lora','Manrope','Merriweather','Montserrat','Mukta','Mulish','Nanum Gothic','Newsreader','Noto Sans','Noto Sans Arabic','Noto Sans Bengali','Noto Sans Devanagari','Noto Sans Gujarati','Noto Sans JP','Noto Sans KR','Noto Sans SC','Noto Sans Tamil','Noto Serif','Nunito','Nunito Sans','Open Sans','Oswald','Outfit','Overpass','Pacifico','Patrick Hand','Playfair Display','Plus Jakarta Sans','Poppins','PT Sans','PT Serif','Quicksand','Raleway','Red Hat Display','Roboto','Roboto Condensed','Roboto Mono','Roboto Serif','Roboto Slab','Rubik','Saira','Sarabun','Signika','Slabo 27px','Source Code Pro','Source Sans 3','Source Serif 4','Space Grotesk','Space Mono','Spectral','Sora','Syne','Teko','Titillium Web','Ubuntu','Urbanist','Varela Round','Vollkorn','Work Sans','Yanone Kaffeesatz','Zilla Slab'];}
 static function parse($raw){$raw=preg_replace('/^\s*\)\]\}\'[^\n]*\n/','',$raw);$j=json_decode($raw,true);$rows=$j['familyMetadataList']??$j['items']??[];$names=[];if(!is_array($rows))return [];foreach($rows as $row){$name=is_array($row)?($row['family']??''):'';if(is_string($name)&&self::validate('gf:'.$name)!=='system')$names[]=$name;}$names=array_values(array_unique($names));natcasesort($names);return array_values($names);}
 static function catalog(){if(!current_user_can('manage_options'))wp_send_json_error('Permission denied',403);check_ajax_referer('neridanora_test','nonce');$catalog_key=defined('NERIDANORA_GOOGLE_FONTS_API_KEY')?NERIDANORA_GOOGLE_FONTS_API_KEY:(defined('NCS_GOOGLE_FONTS_API_KEY')?NCS_GOOGLE_FONTS_API_KEY:'');if(!NERIDANORA_Security::allowed('fonts'))wp_send_json_success(['families'=>[],'full'=>false]);if(!$catalog_key)wp_send_json_success(['families'=>self::fallback(),'full'=>false]);$cache=get_transient('neridanora_google_fonts_catalog_v26');if(is_array($cache)&&count($cache)>500)wp_send_json_success(['families'=>$cache,'full'=>true]);$lock=get_transient('neridanora_google_fonts_lock_v26');if(!$lock){set_transient('neridanora_google_fonts_lock_v26',1,MINUTE_IN_SECONDS);$url=add_query_arg(['key'=>$catalog_key,'sort'=>'alpha'],'https://www.googleapis.com/webfonts/v1/webfonts');$r=wp_safe_remote_get($url,['timeout'=>8,'redirection'=>0,'limit_response_size'=>12000000]);if(!is_wp_error($r)&&wp_remote_retrieve_response_code($r)===200){$names=self::parse(wp_remote_retrieve_body($r));if(count($names)>500){set_transient('neridanora_google_fonts_catalog_v26',$names,7*DAY_IN_SECONDS);wp_send_json_success(['families'=>$names,'full'=>true]);}}}wp_send_json_success(['families'=>self::fallback(),'full'=>false]);}
}
