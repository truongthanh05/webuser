(() => {
  const root = document.querySelector('[data-payments]');
  if (!root) return;
  const el=s=>root.querySelector(s), all=s=>[...root.querySelectorAll(s)];
  const money=n=>Number(n).toLocaleString('vi-VN'), text=(s,v)=>{const n=el(s);if(n)n.textContent=v;};
  let balance=Number(root.dataset.balance),exchangeForm;
  const tabs=all('[data-payment-tab]'),panes=all('[data-payment-pane]');
  const activate=key=>{
    if(!panes.some(p=>p.dataset.paymentPane===key))key='deposit';
    tabs.forEach(t=>{const selected=t.dataset.paymentTab===key;t.setAttribute('aria-selected',String(selected));t.tabIndex=selected?0:-1;});
    panes.forEach(p=>p.hidden=p.dataset.paymentPane!==key);
  };
  el('[data-payment-tabs]').setAttribute('role','tablist');
  tabs.forEach(t=>{
    t.id='coin-tab-'+t.dataset.paymentTab;t.setAttribute('role','tab');t.setAttribute('aria-controls',t.hash.slice(1));
    t.addEventListener('click',e=>{e.preventDefault();activate(t.dataset.paymentTab);history.replaceState(null,'',t.hash);});
    t.addEventListener('keydown',e=>{const i=tabs.indexOf(t);let next;if(e.key==='ArrowRight')next=(i+1)%tabs.length;else if(e.key==='ArrowLeft')next=(i+tabs.length-1)%tabs.length;else if(e.key==='Home')next=0;else if(e.key==='End')next=tabs.length-1;else return;e.preventDefault();tabs[next].click();tabs[next].focus();});
  });
  panes.forEach(p=>{p.setAttribute('role','tabpanel');p.setAttribute('aria-labelledby','coin-tab-'+p.dataset.paymentPane);});
  const hashTab=()=>activate(tabs.find(t=>t.hash===location.hash)?.dataset.paymentTab||(new URL(location.href).searchParams.has('history_page')?'history':'deposit'));
  hashTab();window.addEventListener('hashchange',hashTab);
  all('[data-payment-jump]').forEach(a=>a.addEventListener('click',()=>activate(a.dataset.paymentJump)));
  all('[name=amount]').forEach(i=>i.addEventListener('change',()=>text('[data-package-preview]',`Bạn nhận ${money(Number(i.value)*Number(root.dataset.rate))} Coin với ${money(i.value)}đ`)));
  const updateOffers=()=>all('[data-exchange-form]').forEach(f=>{
    const cost=Number(f.dataset.cost),enabled=root.dataset.exchangeEnabled==='1'&&f.dataset.offerEnabled!=='0';f.querySelector('button').disabled=!enabled||cost>balance;
    f.querySelector('[data-offer-hint]').textContent=!enabled?'Tạm đóng đổi Coin':cost>balance?`Cần thêm ${money(cost-balance)} Coin`:'Sẵn sàng đổi thưởng';
  });
  updateOffers();
  all('[data-exchange-form]').forEach(f=>f.addEventListener('submit',e=>{
    e.preventDefault();exchangeForm=f;text('[data-confirm-name]',f.dataset.name);text('[data-confirm-cost]',money(f.dataset.cost)+' Coin');text('[data-confirm-remaining]',money(balance-Number(f.dataset.cost))+' Coin');
    el('[data-confirm-rewards]').replaceChildren(f.querySelector('.offer-rewards').cloneNode(true));el('[data-exchange-dialog]').showModal();
    text('[data-exchange-note]',f.dataset.svip==='1'?'SVIP kích hoạt ngay và cộng tiếp hạn đang còn. Mỗi ngày về NPC trong nhà để nhận quà, không nhận bù ngày đã bỏ qua.':'Quà sẽ được cấp vào nhân vật của tài khoản này khi online và túi đủ chỗ.');
  }));
  el('[data-confirm-exchange]').addEventListener('click',()=>{
    if(!exchangeForm||Number(exchangeForm.dataset.cost)>balance)return;
    // Keep the original SKU, CSRF token and idempotency key on this form.
    el('[data-confirm-exchange]').disabled=true;HTMLFormElement.prototype.submit.call(exchangeForm);
  });
  const labels={pending_payment:'Chờ thanh toán',paid:'Đã nhận tiền',pending_delivery:'Đã cộng Coin · Đang cấp quà',completed:'Hoàn tất',expired:'Đã hết hạn · Không chuyển tiền',cancelled:'Đã hủy · Không chuyển tiền',failed:'Đang kiểm tra giao dịch'};
  const id=new URL(location.href).searchParams.get('order')||root.dataset.pending;
  if(!/^\d+$/.test(id||''))return;
  let order,offset=0,stopped=false,clock;
  const draw=()=>{
    if(!order)return;el('#payment-order').hidden=false;
    const remaining=Math.max(0,Math.ceil((Date.parse(order.expires_at.replace(' ','T')+'+07:00')-Date.now()-offset)/1000));
    const waiting=order.kind==='deposit'&&order.status==='pending_payment'&&remaining>0;
    text('[data-order-code]',order.order_code);text('[data-order-state]',order.review_reason?'Chờ đối soát':labels[order.status]||order.status);
    if(order.kind==='exchange'&&order.status==='pending_delivery')text('[data-order-state]','Đã trừ Coin · Đang cấp quà');
    if(order.svip)text('[data-order-state]',`Đã cộng ${order.svip.days} ngày SVIP · Hết hạn 00:00 ${order.svip.expires_on} (giờ Việt Nam)`);
    el('#payment-order').dataset.state=order.status;
    if(order.wallet){balance=Number(order.wallet.balance);text('[data-wallet-balance]',money(balance)+' Coin');text('[data-total-coin]',money(order.wallet.total_coin)+' Coin');text('[data-vip-streak]',order.wallet.streak+' ngày');all('[data-first-only]').forEach(n=>n.hidden=order.wallet.first_order_id!==null);updateOffers();}
    text('[data-order-countdown]',waiting?`Quét mã trong ${Math.floor(remaining/60)}:${String(remaining%60).padStart(2,'0')}`:'');
    text('[data-order-va]',order.va||'—');text('[data-order-amount]',money(order.total_vnd));text('[data-order-holder]',order.holder||'');el('[data-bank-details]').hidden=!waiting;
    const image=el('[data-order-qr]');image.hidden=!waiting||!order.qr_payload;
    if(waiting&&order.qr_payload){if(image.getAttribute('src')!==order.qr_payload)image.src=order.qr_payload;}else image.removeAttribute('src');
    el('[data-cancel-form]').hidden=!waiting;el('[data-cancel-form]').action=`/tai-khoan/donate/${id}/huy`;
    const pending=order.kind==='deposit'&&order.status==='pending_payment';el('[data-deposit-form]').hidden=pending;el('[data-pending-hint]').hidden=!pending;
    const rewards=el('[data-order-rewards]');rewards.replaceChildren();
    for(const r of order.rewards){const p=document.createElement('p');p.textContent=`${money(r.quantity_snapshot)} × ${r.reward_name||({gold:'Vàng',gem:'Ngọc',ruby:'Hồng ngọc',coupon:'Coupon'}[r.reward_code_snapshot])||'Vật phẩm'} · ${r.status==='delivered'?'Đã cấp':r.status==='retry'?'Đang chờ cấp lại':'Chờ nhân vật online'}`;rewards.append(p);}
  };
  const copy=async value=>{try{await navigator.clipboard.writeText(String(value));text('[data-copy-status]','Đã sao chép.');}catch{text('[data-copy-status]','Chưa sao chép được. Bạn có thể chọn và chép thông tin ở trên.');}};
  el('[data-copy-va]').addEventListener('click',()=>order&&copy(order.va||''));el('[data-copy-amount]').addEventListener('click',()=>order&&copy(order.total_vnd));
  async function poll(){
    if(stopped)return;
    try{const r=await fetch(`/tai-khoan/donate/${id}`,{headers:{Accept:'application/json'},cache:'no-store'});if(r.status===401||r.status===404){stopped=true;clearInterval(clock);return;}if(!r.ok)throw Error();order=await r.json();offset=Date.parse(order.server_now.replace(' ','T')+'+07:00')-Date.now();draw();if(['completed','expired','cancelled'].includes(order.status)){stopped=true;clearInterval(clock);}}
    catch{text('[data-order-state]','Đang kết nối lại. Nếu đã chuyển tiền, vui lòng chờ xác nhận.');}
    if(!stopped)setTimeout(poll,5000);
  }
  clock=setInterval(draw,1000);poll();
})();
