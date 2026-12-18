document.getElementById('menu')?.addEventListener('click',()=>document.getElementById('nav').classList.toggle('hidden'));
// Confirmation dialog, then loading state.
const dialog=document.getElementById('confirm');
document.addEventListener('submit',e=>{const f=e.target;if(f.method==='dialog')return;
 if(f.dataset.demo){e.preventDefault();const t=document.getElementById('toast');t.textContent=f.dataset.demo;t.hidden=false;f.reset();setTimeout(()=>t.hidden=true,3000);return}
 if(f.dataset.confirm&&!f.dataset.ok){e.preventDefault();dialog.returnValue='';dialog.querySelector('p').textContent=f.dataset.confirm;
  dialog.onclose=()=>{if(dialog.returnValue==='yes'){f.dataset.ok=1;f.requestSubmit()}};dialog.showModal();return}
 const b=e.submitter||f.querySelector('button');if(b&&f.method==='post'){b.disabled=true;b.textContent='Please wait…'}});
const book=document.querySelector('form[data-price]');
if(book){const {from,to,pickup_time:a,return_time:b}=book.elements;from.min=new Date().toLocaleDateString('en-CA');
 const calc=()=>{to.min=from.value||from.min;
  const mins=(new Date(to.value+'T'+b.value)-new Date(from.value+'T'+a.value))/6e4,n=mins>0?Math.ceil(mins/1440):0;
  document.getElementById('days').textContent=n?n+(n>1?' days':' day'):'choose dates and times';document.getElementById('total').textContent='$'+(n*book.dataset.price).toFixed(2)};
 book.addEventListener('input',calc);calc()}
document.querySelectorAll('input[data-preview]').forEach(i=>i.addEventListener('change',()=>{const f=i.files[0],p=document.querySelector(i.dataset.preview);if(f&&p){p.src=URL.createObjectURL(f);p.classList.remove('hidden')}}));
const pw=document.querySelector('[name=password_confirmation]');
pw?.form.addEventListener('input',()=>pw.setCustomValidity(pw.value===pw.form.elements.password.value?'':'Passwords do not match'));
