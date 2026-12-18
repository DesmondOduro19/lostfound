document.querySelector('.burger')?.addEventListener('click',e=>{const n=document.querySelector('nav');const o=n.classList.toggle('open');e.target.setAttribute('aria-expanded',o)});
const form=document.querySelector('input[name=type][type=radio]')?.form;
if(form){
  const sync=()=>{const f=form.type.value==='found';
    document.getElementById('verify').hidden=!f;
    document.getElementById('ptitle').textContent=f?'Report a found item':'Report a lost item';
    document.getElementById('lplace').textContent=f?'Where did you find it?':'Where did you lose it?';
    form.querySelectorAll('#verify input').forEach(i=>i.required=f)};
  form.addEventListener('change',e=>{if(e.target.name==='type')sync()});sync();
  document.getElementById('photo')?.addEventListener('change',e=>{const f=e.target.files[0],p=document.getElementById('prev');
    if(f){p.src=URL.createObjectURL(f);p.hidden=false}else p.hidden=true});
}
document.querySelectorAll('form.inline button[value^=reject]').forEach(b=>b.addEventListener('click',e=>{if(!confirm('Reject this? The user will get an SMS.'))e.preventDefault()}));
