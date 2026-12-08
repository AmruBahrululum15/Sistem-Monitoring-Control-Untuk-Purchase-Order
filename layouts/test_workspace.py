"""Smoke-test role routes and a PO workflow against a disposable test database."""
import pathlib,sys,re,uuid
from datetime import date
sys.path.insert(0,str(pathlib.Path(__file__).resolve().parents[1] / 'auth'))
from test_flow import Client, contains, redirect
if len(sys.argv) != 3:
 raise SystemExit('Usage: python layouts/test_workspace.py <test-base-url> <test-password-file>')
base=sys.argv[1]
password=pathlib.Path(sys.argv[2]).read_text().strip()
today=date.today()
period=f'bulan={today.month}&tahun={today.year}'
roles={
 'purchasing': ['dashboard_purchasing', 'datapomasuk','pembelian','pembelian_list','daftar_pembelian','master_barang','dashboardpuchasing','input_pembelian'],
 'ppic': ['dashboard_ppic','dashboard_ppic2','databarangkeluar','approve_konfirmasi_pengiriman','approve_po','surat_jalan','data_surat_jalan','pilih_barang','create_po','invoice_list'],
 'produksi':['dashboard_produksi'],
 'gudang':['dashboard_warehouse','barang_finish_good','barang_pengiriman','barang_consumable','barang_keluar_consumable'],
 'finance':['invoice_list','pilih_barang'],
 'admin':['account_requests','dashboard','masuk','keluar','index','perbulan','export','exportbarangkeluar','exportbarangmasuk','exportperbulan']
}
clients={}
for role, pages in roles.items():
 c=clients[role]=Client(base)
 redirect(c.submit('login.php',{'username':'ui_'+role,'password':password}),pages[0]+'.php')
 for page in pages:
  status,location,body=c.request(page+'.php')
  assert status == 200 and 'workspace-sidebar' in body,(role,page,status,location)
  print(role,page,status,'shell')
assert clients['purchasing'].request('dashboard_warehouse.php')[0]==403
c=clients['purchasing']
name='UI-QA-'+uuid.uuid4().hex[:9]
row={'po_number':name,'supplier':'UI QA customer','nama_barang':'UI QA item','jumlah':'3','tanggal':today.isoformat(),'harga':'50000'}
r=c.submit('proses_tambah_po.php',row,'datapomasuk.php')
assert r[1]=='datapomasuk.php',r[:2]
route='datapomasuk.php?'+period+'&q='+name
page=c.request(route)
contains(page,name)
contains(page,'Menampilkan 1–1 dari 1 PO')
row_id=re.search(r'name="id" value="(\d+)"',page[2])[1]
contains(c.request(route+'&customer=A'), 'Tidak ada hasil yang cocok')
for typ,magic in [('excel','PK'),('pdf','%PDF')]:
 code,_,body=c.request('exportpomasuk.php?'+period+'&q='+name+'&type='+typ)
 assert code==200 and body.startswith(magic),(typ,code,body[:160])
r=c.submit('proses_edit_po.php',{**row,'id':row_id,'edit':'1','jumlah':'9'},'datapomasuk.php')
redirect(r,'datapomasuk.php')
contains(c.request(route),'ws-number">9')
ppic=clients['ppic']
r=ppic.submit('detail_po.php?id='+row_id,{'status_ppic':'Diterima','catatan_penolakan':''})
assert r[1]=='dashboard_ppic.php',r[:2]
contains(c.request(route),'Diterima')
redirect(c.submit('proses_hapus_po.php',{'id':row_id},'datapomasuk.php'),'datapomasuk.php')
contains(c.request(route),'Tidak ada hasil yang cocok')
print('PASS search, customer filter, purchasing/PPIC access, add, edit, approve, delete, export Excel/PDF')
