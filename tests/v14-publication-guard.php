<?php
require __DIR__.'/../app/Services/PublicationGuard.php';
use App\Services\PublicationGuard;
$cases=[['https://example.com/job','Sample Software Engineer Job',true],['https://sub.example.org/foo','Job',true],['https://EXAMPLE.NET./foo','Job',true],['https://www.gov.uk/find-a-job','Recruitment resources',false],['https://www.sussex.ac.uk/study','Scholarship',false],['javascript:alert(1)','News',true],['https://user:password@www.gov.uk/foo','Job',true],['https://127.0.0.1/foo','Job',true],['https://example.com.evil.org/foo','Job',false],['https://www.gov.uk/find-a-job','Sample Software Engineer Job',true]];
foreach($cases as [$url,$title,$expected]){if(PublicationGuard::invalid($url,$title)!==$expected){fwrite(STDERR,"FAIL $url\n");exit(1);}}
$samples=[['Sample Software Engineer Job','sample-software-engineer-job',true],['Test Job','test-job',true],['Placeholder listing','',true],['The Daily Star','resource-the-daily-star',false],['Test preparation centre','test-prep',false]];
foreach($samples as [$title,$slug,$expected]){if(PublicationGuard::looksLikeSample($title,$slug)!==$expected){fwrite(STDERR,"FAIL sample guard: $title\n");exit(1);}}
echo (count($cases)+count($samples))." publication guard tests passed\n";
