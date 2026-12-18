<?php
if (!defined('ABSPATH')) exit;
/** Optional buffered SSE response format via the public WordPress HTTP API. */
final class NERIDANORA_Stream {
    private $buffer='', $text='', $pending='', $failed=false, $finished=false, $context_error=false, $usage=[], $secrets=[];
    private $provider;
    public function __construct($provider, $secrets=[]) { $this->provider=$provider; $this->secrets=array_values(array_filter($secrets,static function($s){return is_string($s)&&strlen($s)>=8;})); }
    /** Keep a suffix that could be the beginning of a credential until the next delta. */
    private function release($final=false) {
        $safe=$this->pending;
        foreach($this->secrets as $secret)$safe=str_replace($secret,'[redacted credential]',$safe);
        $hold=0;if(!$final)foreach($this->secrets as $secret){for($i=min(strlen($secret)-1,strlen($safe));$i>$hold;$i--){if(substr($safe,-$i)===substr($secret,0,$i)){$hold=$i;break;}}}
        $chunk=$hold?substr($safe,0,-$hold):$safe;$this->pending=$hold?substr($safe,-$hold):'';
        if($chunk!=='')$this->text.=$chunk;
    }
    public function feed($bytes){
        $this->buffer.=$bytes;
        if(strlen($this->buffer)>1048576){$this->failed=true;return;}
        while(($pos=strpos($this->buffer,"\n"))!==false){$line=rtrim(substr($this->buffer,0,$pos),"\r");$this->buffer=substr($this->buffer,$pos+1);if(strpos($line,'data:')!==0)continue;$raw=trim(substr($line,5));if($raw==='[DONE]'){$this->finished=true;continue;}$j=json_decode($raw,true);if(!is_array($j))continue;if(isset($j['error'])||($j['type']??'')==='error'){$this->failed=true;if($this->text===''&&$this->pending===''&&NERIDANORA_Studio::context_rejected(400,$j))$this->context_error=true;continue;}$delta='';
            if($this->provider==='gemini'){foreach((array)($j['candidates'][0]['content']['parts']??[]) as $part)if(is_array($part)&&empty($part['thought'])&&is_string($part['text']??null))$delta.=$part['text'];if(!empty($j['candidates'][0]['finishReason']))$this->finished=true;if(is_array($j['usageMetadata']??null))$this->usage['usageMetadata']=$j['usageMetadata'];}
            elseif($this->provider==='anthropic'){if(($j['type']??'')==='content_block_delta'&&($j['delta']['type']??'')==='text_delta')$delta=$j['delta']['text']??'';if(($j['type']??'')==='message_stop')$this->finished=true;$u=$j['usage']??$j['message']['usage']??null;if(is_array($u))$this->usage['usage']=array_merge($this->usage['usage']??[],$u);}
            else{$delta=$j['choices'][0]['delta']['content']??'';if(!empty($j['choices'][0]['finish_reason']))$this->finished=true;if(is_array($j['usage']??null))$this->usage['usage']=$j['usage'];}
            if(is_string($delta)&&$delta!==''&&!$this->failed){if(strlen($this->text)+strlen($this->pending)+strlen($delta)>262144){$this->failed=true;continue;}$this->pending.=$delta;$this->release(false);}
        }
    }
    public function finish(){if($this->buffer!=='')$this->feed("\n");$this->release(true);return !$this->failed&&$this->finished&&trim($this->text)!==''?$this->text:NERIDANORA_Studio::error('Streaming response was unavailable or interrupted. Disable streaming or try another model.',502);}
    public function request($b,$messages,$test=false,$reserved=false){
        for($attempt=0;$attempt<2;$attempt++){
            $parts=NERIDANORA_Studio::request_parts($b,$messages,$attempt>0);if(is_wp_error($parts))return $parts;
            [$p,$url,$headers,$body]=$parts;
            if($p==='gemini')$url=str_replace(':generateContent',':streamGenerateContent?alt=sse',$url);else $body['stream']=true;
            $headers['Accept']='text/event-stream';$headers['Accept-Encoding']='identity';
            $json=wp_json_encode($body);if(!is_string($json))return NERIDANORA_Studio::error('The request could not be encoded. Check the chatbot instructions and selected content.',502);
            if(!$test&&(!$reserved||$attempt>0)&&!NERIDANORA_Studio::throttle('neridanora_d_'.gmdate('Ymd'),(int)get_option(NERIDANORA_Studio::LIMIT,200),DAY_IN_SECONDS+60))return NERIDANORA_Studio::error('Daily chat allowance reached. Please return later.',429);
            // WordPress HTTP API buffers the complete SSE response; do not execute a live transport outside it.
            $r=wp_safe_remote_post($url,['headers'=>$headers,'body'=>$json,'timeout'=>45,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>1048576]);
            if(is_wp_error($r))return NERIDANORA_Studio::error('Unable to stream from the AI provider.',502);
            $code=wp_remote_retrieve_response_code($r);$raw=wp_remote_retrieve_body($r);
            if($code>=200&&$code<300){
                if(!is_string($raw)||strlen($raw)>1048576)return NERIDANORA_Studio::error('Streaming response exceeded the allowed size.',502);
                $decoded=json_decode($raw,true);
                $context=NERIDANORA_Studio::context_rejected(400,$decoded);
                if(!$context){
                    foreach(str_split($raw,8192) as $chunk)$this->feed($chunk);
                    $answer=$this->finish();$context=$this->context_error;
                    if(!$context){if(!is_wp_error($answer))NERIDANORA_V2::record($b,$this->usage,$body,$answer);return $answer;}
                }
            }else $context=NERIDANORA_Studio::context_rejected($code,is_string($raw)?json_decode($raw,true):null);
            if($attempt===0&&$context&&NERIDANORA_Studio::has_context($b)){
                $this->buffer='';$this->text='';$this->pending='';$this->failed=false;$this->finished=false;$this->context_error=false;$this->usage=[];
                continue;
            }
            if($context)return NERIDANORA_Studio::provider_error($code,$test,true);
            return NERIDANORA_Studio::error('Streaming is unavailable for this model or provider (HTTP '.(int)$code.'). Disable streaming and try again.',502);
        }
        return NERIDANORA_Studio::error('Streaming response was unavailable.',502);
    }
    public static function complete($b,$messages,$test=false,$reserved=false){
        if(empty($b['streaming'])||$b['provider']==='wordpress')return NERIDANORA_V2::complete($b,$messages,$test,$reserved);
        $secrets=[];foreach(array_keys(NERIDANORA_Studio::providers()) as $p)$secrets[]=NERIDANORA_Studio::key($p);
        $stream=new self($b['provider'],$secrets);$answer=$stream->request($b,$messages,$test,$reserved);
        if(is_wp_error($answer)&&in_array((int)($answer->get_error_data()['status']??0),[502,503],true)&&($backup=NERIDANORA_V2::backup($b)))$answer=NERIDANORA_Studio::ask($backup,$messages,$test);
        return $answer;
    }
}
