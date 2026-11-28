<?php
return [
 'preview'=>env('OBM_AD_PREVIEW',false),
 'publisher'=>env('OBM_ADSENSE_PUBLISHER',''),
 'slots'=>[
  'home_top'=>env('OBM_AD_HOME_TOP',''),
  'home_bottom'=>env('OBM_AD_HOME_BOTTOM',''),
  'category_bottom'=>env('OBM_AD_CATEGORY_BOTTOM',''),
  'directory_bottom'=>env('OBM_AD_DIRECTORY_BOTTOM',''),
 ],
 'products'=>[
  ['name'=>'HouseholdOS','label'=>'Family organisation','description'=>'Manage household tasks and renewals in one place.','url'=>env('OBM_HOUSEHOLD_URL','https://householdosapp.com/'),'initials'=>'H','logo'=>'assets/products/householdos.png'],
  ['name'=>'HouseholdApp','label'=>'Family app','description'=>'Use the Household app to manage family routines, tasks and renewals on the go.','url'=>env('OBM_HOUSEHOLD_APP_URL','https://householdosapp.com/'),'initials'=>'HA','logo'=>'assets/products/householdapp.png'],
  ['name'=>'MentoClock','label'=>'Business attendance','description'=>'Staff clock-in and clock-out, attendance and reporting.','url'=>env('OBM_CLOCK_URL','https://mentoclock.com/'),'initials'=>'MC','logo'=>'assets/products/mentoclock.webp'],
  ['name'=>'MentoClock App','label'=>'Mobile app','description'=>'The MentoClock app helps employees clock in and out and track attendance from their phones.','url'=>env('OBM_CLOCK_APP_URL','https://mentoclock.com/'),'initials'=>'MCA','logo'=>'assets/products/mentoclock.webp'],
  ['name'=>'MentoAcc','label'=>'Accounting software','description'=>'Explore accounting software solutions from Mento Software.','url'=>env('OBM_ACCOUNTING_URL','https://mentoac.co.uk/'),'initials'=>'MA','logo'=>'assets/products/mentosoftware.webp'],
 ],
 'commercial_slots'=>[
  ['badge'=>'Commercial space','title'=>'Advertise on OBM','description'=>'Promote your business, service or event to Bangla audiences in Bangladesh and abroad.','url'=>env('OBM_AD_SLOT_1_URL','mailto:info@mentosoftware.co.uk?subject=OBM%20Advertising%20Enquiry'),'cta'=>'Book this space'],
  ['badge'=>'Sponsor highlight','title'=>'Featured partner slot','description'=>'Ideal for universities, travel services, recruitment, banks, healthcare or trusted community brands.','url'=>env('OBM_AD_SLOT_2_URL','mailto:info@mentosoftware.co.uk?subject=OBM%20Sponsor%20Enquiry'),'cta'=>'Become a sponsor'],
  ['badge'=>'Campaign space','title'=>'Promote an offer or launch','description'=>'Use this area for app launches, campaigns, seasonal promotions or diaspora community outreach.','url'=>env('OBM_AD_SLOT_3_URL','mailto:info@mentosoftware.co.uk?subject=OBM%20Campaign%20Enquiry'),'cta'=>'Advertise with OBM'],
 ],
];
