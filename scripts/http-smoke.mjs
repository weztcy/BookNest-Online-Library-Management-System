// Local integration checks against the real MariaDB-backed app. Uses .env without printing credentials.
import {readFileSync} from 'node:fs'
import assert from 'node:assert/strict'
const base=process.env.BOOKNEST_URL||'http://localhost:8088'
if(!/^http:\/\/(localhost|127\.0\.0\.1):\d+$/.test(base))throw new Error('Smoke test is restricted to local BookNest.')
const env=Object.fromEntries(readFileSync(new URL('../.env',import.meta.url),'utf8').replace(/^\uFEFF/,'').split(/\r?\n/).filter(Boolean).map(l=>{const i=l.indexOf('=');return[l.slice(0,i),l.slice(i+1)]}))
function client(){let jar=new Map(),token='';return async(path,method='GET',data=null,expected=null)=>{
  const r=await fetch(base+'/api'+path,{method,headers:{Accept:'application/json',Cookie:[...jar].map(([k,v])=>k+'='+v).join('; '),...(data?{'Content-Type':'application/json'}:{}),...(method!=='GET'&&token?{'X-CSRF-TOKEN':token}:{})},...(data?{body:JSON.stringify(data)}:{})})
  for(const cookie of r.headers.getSetCookie()){const pair=cookie.split(';')[0],i=pair.indexOf('=');jar.set(pair.slice(0,i),pair.slice(i+1))}
  const text=await r.text();let result;try{result=JSON.parse(text)}catch{result=text}
  if(path==='/csrf')token=result.token
  if(expected)assert.equal(r.status,expected,JSON.stringify(result));else assert(r.ok,`${method} ${path}: ${r.status} ${JSON.stringify(result)}`)
  return result
}}
const admin=client();await admin('/csrf');await admin('/login','POST',{email:'admin@booknest.local',password:env.DEMO_PASSWORD});await admin('/csrf')
const uiEmail='ui-test@booknest.test',uiPassword='BookNestUiTest2026'
async function findUser(email){return(await admin('/users?q='+encodeURIComponent(email))).data.find(u=>u.email===email)}
async function setTestUser(email,status='Active',roleName='Member'){
  const u=await findUser(email),roles=(await admin('/roles')).roles,role=roles.find(r=>r.name===roleName)
  return admin('/users'+(u?'/'+u.id:''),u?'PUT':'POST',{name:email===uiEmail?'Pembaca Uji':'Pembaca Integrasi',email,phone:'0800000000',address:'Data uji lokal BookNest',role_id:role.id,status,password:uiPassword,reason:'Pengujian integrasi lokal otomatis'})
}
if(process.argv.includes('--ui-fixtures')){
  await setTestUser(uiEmail);await setTestUser('ui-staff-test@booknest.test','Active','Librarian');await setTestUser('ui-admin-test@booknest.test','Active','Admin');
  console.log('Temporary UI fixtures activated. Run --cleanup after browser QA.');process.exit(0)
}
if(process.argv.includes('--cleanup')){
  const u=await findUser(uiEmail)
  if(u){
    for(const l of (await admin('/loans?status=Pending')).data.filter(l=>l.user_id===u.id))await admin('/loans/'+l.id+'/action','POST',{action:'cancel',reason:'Pembersihan pengujian UI'})
    for(const r of (await admin('/reservations')).data.filter(r=>r.user_id===u.id&&['Pending','Queued','Ready'].includes(r.status)))await admin('/reservations/'+r.id+'/action','POST',{action:'cancel',reason:'Pembersihan pengujian UI'})
    await setTestUser(uiEmail,'Suspended')
  }
  for(const [email,role]of[['ui-staff-test@booknest.test','Librarian'],['ui-admin-test@booknest.test','Admin']])if(await findUser(email))await setTestUser(email,'Suspended',role)
  console.log('Temporary UI test accounts suspended; pending holds released.');process.exit(0)
}
const anon=client();await anon('/loans','GET',null,401);await anon('/login','POST',{email:'nobody@booknest.test',password:'invalid'},419)
const info=await anon('/info');assert(info.counts.books>=16)
const qa=await setTestUser(uiEmail);const member=client();await member('/csrf');await member('/login','POST',{email:uiEmail,password:uiPassword});await member('/csrf');await member('/settings','GET',null,403)
const fixture=await anon('/books?q=Clean%20Code');const book=await anon('/books/'+fixture.data[0].id)
const copy=book.copies.find(c=>c.status==='Available');assert(copy,'Need a free Clean Code copy')
const old=(await admin('/settings'));await admin('/settings','PUT',{...old,block_unpaid:false})
try {
  // Independent authenticated sessions and concurrent requests target one physical copy.
  const second=client();await second('/csrf');await second('/login','POST',{email:'admin@booknest.local',password:env.DEMO_PASSWORD});await second('/csrf')
  const race=await Promise.allSettled([admin('/loans','POST',{user_id:qa.id,copy_ids:[copy.id]}),second('/loans','POST',{user_id:qa.id,copy_ids:[copy.id]})])
  assert.equal(race.filter(r=>r.status==='fulfilled').length,1,'Exactly one allocation may succeed')
  assert.match(race.find(r=>r.status==='rejected').reason.message,/422/,'The losing request must be a validation conflict, not a server error')
  const loan=race.find(r=>r.status==='fulfilled').value;assert.equal(loan.status,'Active')
  const mine=await member('/loans');assert(mine.data.some(l=>l.id===loan.id))
  await admin('/loans/'+loan.id+'/returns','POST',{items:[{item_id:loan.items[0].id,condition:'Good'}]})
  const reserved=await member('/reservations','POST',{book_id:book.id});assert.equal(reserved.status,'Ready')
  await member('/reservations/'+reserved.id+'/action','POST',{action:'cancel',reason:'Pengujian selesai'})
  const dash=await admin('/dashboard');assert(dash.counts.books>=16)
  const reports=await admin('/reports?type=collection&from=2000-01-01&to=2099-01-01');assert(reports.rows.length>=48)
  await member('/forgot-password','POST',{email:uiEmail})
  console.log('PASS: session + CSRF, access isolation, MariaDB concurrent allocation, checkout, return, reservation, dashboard, reports, reset mail.')
}finally{await admin('/settings','PUT',old);if(!process.argv.includes('--keep-ui-user'))await setTestUser(uiEmail,'Suspended')}
if(process.argv.includes('--keep-ui-user')){
  await setTestUser('ui-staff-test@booknest.test','Active','Librarian');await setTestUser('ui-admin-test@booknest.test','Active','Admin')
  console.log('Temporary UI fixtures ready for Member, Librarian and Admin (password defined in this script). Run with --cleanup after browser QA.')
}
