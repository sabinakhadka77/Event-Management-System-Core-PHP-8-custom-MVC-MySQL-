(function(){
  'use strict';
  var $=function(s,r){return (r||document).querySelector(s)},$$=function(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s))};

  // mobile menu
  var t=$('.nav-toggle'),m=$('#menu'); if(t&&m) t.addEventListener('click',function(){m.classList.toggle('open')});
  // dismiss alerts
  $$('.alert-x').forEach(function(b){b.addEventListener('click',function(){b.parentNode.remove()})});
  // confirm dialogs on destructive forms
  $$('form[data-confirm]').forEach(function(f){f.addEventListener('submit',function(e){if(!confirm(f.getAttribute('data-confirm')))e.preventDefault()})});
  // select-all checkbox
  $$('[data-check-all]').forEach(function(c){c.addEventListener('change',function(){$$('input[name="reg[]"]').forEach(function(x){x.checked=c.checked})})});
  // image preview
  $$('input[data-preview]').forEach(function(i){i.addEventListener('change',function(){
    var f=i.files[0]; if(!f)return;
    if(f.size>2*1024*1024){alert('Image must be 2 MB or smaller.');i.value='';return}
    var img=$('.preview',i.parentNode)||document.createElement('img');img.className='preview';img.src=URL.createObjectURL(f);i.parentNode.appendChild(img)})});
  // password strength meter
  $$('input[data-strength]').forEach(function(i){var out=$('#pw-meter');if(!out)return;
    i.addEventListener('input',function(){var v=i.value,s=0;
      if(v.length>=8)s++;if(/[A-Z]/.test(v))s++;if(/[a-z]/.test(v))s++;if(/\d/.test(v))s++;if(/[^A-Za-z0-9]/.test(v))s++;
      var L=['','Very weak','Weak','Fair','Strong','Very strong'];out.textContent=v?L[s]:'';
      out.style.color=s<3?'#dc2626':s<4?'#ea580c':'#16a34a'})});
  // client-side validation hints (server remains authoritative)
  $$('form[data-validate]').forEach(function(f){f.addEventListener('submit',function(e){
    var bad=false;$$('input[required]',f).forEach(function(i){var ok=i.checkValidity();i.classList.toggle('invalid',!ok);if(!ok)bad=true});
    var p=$('input[name=password]',f),c=$('input[name=password_confirm]',f);
    if(p&&c&&p.value!==c.value){c.classList.add('invalid');bad=true}
    if(bad){e.preventDefault();var first=$('.invalid',f);if(first)first.focus()}})});
  // event form: date sanity checks
  $$('form[data-event-form]').forEach(function(f){f.addEventListener('submit',function(e){
    var g=function(n){var el=$('[name='+n+']',f);return el&&el.value?new Date(el.value):null};
    var s=g('start_datetime'),en=g('end_datetime'),ro=g('registration_opens_at'),rc=g('registration_closes_at'),msg='';
    if(s&&en&&en<=s)msg='End must be after the start.';
    else if(ro&&rc&&rc<=ro)msg='Registration must close after it opens.';
    else if(s&&rc&&rc>s)msg='Registration must close before the event starts.';
    var cap=$('[name=capacity]',f);if(!msg&&cap&&(parseInt(cap.value,10)<1))msg='Capacity must be at least 1.';
    if(msg){e.preventDefault();alert(msg)}})});
  // count-up animation for dashboard KPIs
  $$('[data-count]').forEach(function(el){var n=parseInt(el.getAttribute('data-count'),10);if(!n||n>5000)return;var i=0,st=Math.max(1,Math.ceil(n/25));
    var t=setInterval(function(){i=Math.min(n,i+st);el.textContent=i;if(i>=n)clearInterval(t)},25)});
})();
