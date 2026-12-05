<?php
namespace App\Services;
class OpportunityRegions {
 public const LABELS=['bangladesh'=>'Bangladesh','uk'=>'United Kingdom','europe'=>'Europe','middle-east'=>'Middle East','north-america'=>'North America','asia-oceania'=>'Asia & Oceania'];
 // Support provider ISO codes in either case and common directory labels. UK is separate from continental Europe.
 public const COUNTRIES=[
 'bangladesh'=>['Bangladesh','BD','bd'],
 'uk'=>['United Kingdom','UK','GB','gb','uk','Great Britain'],
 'europe'=>['France','FR','fr','Germany','DE','de','Italy','IT','it','Spain','ES','es','Netherlands','NL','nl','Belgium','BE','be','Austria','AT','at','Sweden','SE','se','Norway','NO','no','Switzerland','CH','ch','Poland','PL','pl','Portugal','PT','pt','Ireland','IE','ie','Denmark','DK','dk','Finland','FI','fi','Greece','GR','gr','Czech Republic','Czechia','CZ','cz','Romania','RO','ro','Hungary','HU','hu'],
 'middle-east'=>['Saudi Arabia','SA','sa','United Arab Emirates','UAE','AE','ae','Qatar','QA','qa','Kuwait','KW','kw','Oman','OM','om','Bahrain','BH','bh','Jordan','JO','jo','Turkey','Türkiye','TR','tr'],
 'north-america'=>['USA','United States','United States of America','US','us','Canada','CA','ca'],
 'asia-oceania'=>['Australia','AU','au','New Zealand','NZ','nz','India','IN','in','Malaysia','MY','my','Singapore','SG','sg','Japan','JP','jp','South Korea','KR','kr','China','CN','cn','Hong Kong','HK','hk','Pakistan','PK','pk','Indonesia','ID','id','Thailand','TH','th']];
}
