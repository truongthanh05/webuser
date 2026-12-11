(() => {
  const root=document.querySelector('[data-payments]');if(!root)return;
  const el=s=>root.querySelector(s), money=n=>Number(n).toLocaleString('vi-VN');
  const labels={pending_payment:'Chờ thanh toán',paid:'Đã nhận tiền',pending_delivery:'Đã cộng Coin · Đang cấp quà vào game',completed:'Hoàn tất',expired:'Hết hạn · Không chuyển tiền',cancelled:'Đã hủy · Không chuyển tiền',failed:'Đang xử lý lỗi'};
  const id=new URL(location.href).searchParams.get('order')||root.dataset.pending;
  if(!/^\d+$/.test(id||''))return;
  let order,offset=0,stopped=false;
  const text=(s,v)=>{el(s).textContent=v;};
  const draw=()=>{
    if(!order)return;el('#payment-order').hidden=false;
    const remaining=Math.max(0,Math.ceil((Date.parse(order.expires_at.replace(' ','T')+'+07:00')-Date.now()-offset)/1000));
    const waiting=order.status==='pending_payment'&&remaining>0;
    text('[data-order-code]',order.order_code);text('[data-order-state]',order.review_reason?'Chờ đối soát':labels[order.status]||order.status);
    if(order.kind==='exchange'&&order.status==='pending_delivery')text('[data-order-state]','Đã trừ Coin · Đang cấp quà vào game');
    if(order.wallet){text('[data-wallet-balance]',money(order.wallet.balance)+' Coin');text('[data-total-coin]',money(order.wallet.total_coin)+' Coin');text('[data-vip-streak]',order.wallet.streak+' ngày');text('[data-first-status]',order.wallet.first_order_id===null?'Bạn còn quyền nạp đầu. Chỉ giao dịch thành công đầu tiên mới sử dụng quyền này.':'Tài khoản đã có giao dịch nạp đầu thành công.');}
    text('[data-order-countdown]',waiting?`Còn ${Math.floor(remaining/60)}:${String(remaining%60).padStart(2,'0')}`:'');
    text('[data-order-va]',order.va||'—');text('[data-order-amount]',money(order.total_vnd));text('[data-order-holder]',order.holder||'');
    const image=el('[data-order-qr]');image.hidden=!waiting||!order.qr_payload;
    if(waiting&&order.qr_payload)image.src=order.qr_payload;else image.removeAttribute('src');
    el('[data-cancel-form]').hidden=!waiting;el('[data-cancel-form]').action=`/tai-khoan/donate/${id}/huy`;
    const rewards=el('[data-order-rewards]');rewards.replaceChildren();
    for(const r of order.rewards){const p=document.createElement('p');p.textContent=`${money(r.quantity_snapshot)} × ${r.reward_name||({gold:'Vàng',gem:'Ngọc',ruby:'Hồng ngọc',coupon:'Coupon'}[r.reward_code_snapshot])||'Vật phẩm'} · ${r.status==='delivered'?'Đã cấp':r.status==='retry'?'Chờ cấp lại (túi/tài nguyên đầy hoặc cần kiểm tra cấu hình)':'Chờ nhân vật online'}`;rewards.append(p);}
  };
  el('[data-copy-va]').addEventListener('click',()=>navigator.clipboard?.writeText(order.va||''));
  el('[data-copy-amount]').addEventListener('click',()=>navigator.clipboard?.writeText(String(order.total_vnd)));
  async function poll(){
    if(stopped)return;
    try{const r=await fetch(`/tai-khoan/donate/${id}`,{headers:{Accept:'application/json'},cache:'no-store'});if(r.status===401||r.status===404){stopped=true;return;}if(!r.ok)throw Error();order=await r.json();offset=Date.parse(order.server_now.replace(' ','T')+'+07:00')-Date.now();draw();if(['completed','expired','cancelled'].includes(order.status))stopped=true;}
    catch{ text('[data-order-state]','Đang kết nối lại để kiểm tra. Không tạo đơn khác nếu đã chuyển tiền.'); }
    if(!stopped)setTimeout(poll,5000);
  }
  setInterval(draw,1000);poll();
})();
