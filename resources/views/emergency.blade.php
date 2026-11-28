@extends('layout')
@section('title','Bangladesh Emergency Numbers & National Helplines | Online Bangla Media')
@section('description','Find Bangladesh national emergency, fire service, child protection and government information helplines with tap-to-call links.')
@section('body')
<style>
.obm-help-hero{background:linear-gradient(110deg,#86162d,#d7193c);color:#fff;padding:clamp(22px,4vw,48px);border-radius:16px;margin-bottom:26px}.obm-help-hero h1{font-size:clamp(25px,4vw,38px);margin:8px 0}.obm-help-hero p{line-height:1.6;max-width:780px}.obm-help-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,245px),1fr));gap:14px;margin:16px 0 28px}.obm-help-card{border:1px solid #dce5e1;background:#fff;border-radius:12px;padding:20px;min-width:0}.obm-help-card h3{font-size:16px;margin:8px 0}.obm-help-card p{color:#52645e;line-height:1.5}.obm-help-card a{display:inline-block;color:#006a4e;font-weight:800;font-size:26px}.obm-help-card.urgent{border-top:4px solid #c3223c}.obm-help-card.urgent a{color:#b61530}.obm-help-source{line-height:1.7;padding:18px;background:#eef5f1;border-radius:8px}.obm-help-source a{color:#006a4e;text-decoration:underline}
</style>
<p><a href="/">Home</a> / Emergency &amp; helplines</p>
<section class="obm-help-hero"><small>IMPORTANT NUMBERS · জরুরি সেবা</small><h1>Emergency &amp; National Helplines</h1><p>For an immediate emergency in Bangladesh, call 999. The numbers below are Bangladesh domestic service numbers and may not work when calling from overseas.</p><a class="action" href="tel:999">Call 999</a></section>
<h2>Emergency and protection services</h2>
<div class="obm-help-grid">
@foreach(['999'=>['National Emergency','Police, fire and ambulance emergency assistance.'],'102'=>['Fire Service','Fire service hotline.'],'109'=>['Women & Children Support','Support for violence against women and children.'],'1098'=>['Child Helpline','Child protection and assistance.']] as $number=>$service)
<div class="obm-help-card urgent"><a href="tel:{{ $number }}" aria-label="Call {{ $service[0] }} on {{ $number }}">{{ $number }}</a><h3>{{ $service[0] }}</h3><p>{{ $service[1] }}</p></div>
@endforeach
</div>
<h2>Government and citizen services</h2>
<div class="obm-help-grid">
@foreach(['333'=>'Government information and services','106'=>'Anti-Corruption Commission','105'=>'National Identity Card support','16122'=>'Land services','16445'=>'Passport information','16135'=>'Expatriate call centre','16999'=>'Electricity services','16357'=>'Labour helpline','16123'=>'Agricultural call centre','16111'=>'Coast Guard hotline'] as $number=>$label)
<div class="obm-help-card"><a href="tel:{{ $number }}" aria-label="Call {{ $label }} on {{ $number }}">{{ $number }}</a><h3>{{ $label }}</h3></div>
@endforeach
</div>
<div class="obm-help-source"><strong>Official references</strong><p>Numbers cross-referenced on 28 November 2026 with the <a href="https://www.police.gov.bd/en/hot_line_number" rel="noopener noreferrer">Bangladesh Police hotline directory</a> and <a href="https://bangladesh.gov.bd/?Itemid=27&amp;id=4&amp;option=com_content&amp;q=bn&amp;task=section">Bangladesh National Portal</a>. Calls have not been individually tested. Service availability and charges may vary.</p><a href="/submit">Report incorrect information →</a></div>
@endsection
