(function(){
  const tabs=[...document.querySelectorAll('[data-bulk-tab]')];
  const panels=[...document.querySelectorAll('[data-bulk-panel]')];
  tabs.forEach(tab=>tab.addEventListener('click',()=>{
    tabs.forEach(t=>t.classList.toggle('active',t===tab));
    panels.forEach(p=>p.classList.toggle('active',p.dataset.bulkPanel===tab.dataset.bulkTab));
  }));
  const panel=document.getElementById('bulkPanel'), account=document.getElementById('bulkAccount'), sender=document.getElementById('bulkSender');
  function filterOptions(select,panelId,placeholder){
    [...select.options].forEach((option,index)=>{
      if(index===0){option.hidden=false;return;}
      option.hidden=String(option.dataset.panel)!==String(panelId);
      if(option.hidden && option.selected) select.value='';
    });
    if(!panelId) select.value='';
    if(placeholder && select.options[0]) select.options[0].textContent=placeholder;
  }
  function updatePanel(){
    const id=panel.value;
    filterOptions(account,id,'انتخاب حساب پنل');
    filterOptions(sender,id,'انتخاب سرشماره');
    const selected=panel.options[panel.selectedIndex];
    const method=document.getElementById('bulkMethod');
    const fileOption=[...method.options].find(o=>o.value==='file');
    if(fileOption) fileOption.disabled=!!selected && selected.dataset.class!=='mediana';
    if(method.value==='file' && fileOption && fileOption.disabled) method.value='webservice';
  }
  if(panel){panel.addEventListener('change',updatePanel);updatePanel();}
  const org=document.getElementById('bulkOrganization'), manual=document.getElementById('bulkManualWrap');
  function updateManual(){if(manual)manual.style.display=org && org.value!=='0'?'none':'block';}
  if(org){org.addEventListener('change',updateManual);updateManual();}
  const message=document.getElementById('bulkMessage'), chars=document.getElementById('bulkCharCount'), segments=document.getElementById('bulkSegmentCount');
  const faDigits=n=>String(n).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
  function updateCounter(){
    if(!message)return;
    const text=message.value;
    if(chars)chars.textContent=faDigits([...text].length)+' کاراکتر';
    const gsm=/^[\x00-\x7F]*$/.test(text);
    const length=[...text].length;
    const size=gsm?(length<=160?160:153):(length<=70?70:67);
    const count=Math.max(1,Math.ceil(length/size));
    if(segments)segments.textContent='تعداد بخش تقریبی: '+faDigits(count);
  }
  if(message){message.addEventListener('input',updateCounter);updateCounter();}
})();