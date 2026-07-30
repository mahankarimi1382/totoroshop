(function () {
  // اگر قبلاً دکمه ساخته شده، دیگر ساخته نشود
  if (document.getElementById('whatsapp-float-btn')) return;

  const phoneNumber = '989305485308';

  const style = document.createElement('style');
  style.innerHTML = `
    #whatsapp-float-btn {
      position: fixed;
      right: 40px; /* این مقدار را زیاد کنید تا دکمه بیشتر به چپ برود */
      bottom: 40px;
      width: 60px;
      height: 60px;
      background-color: #25d366;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 2px 2px 10px rgba(0,0,0,0.3);
      z-index: 999999;
      cursor: pointer;
      transition: transform 0.3s ease;
      text-decoration: none;
    }
    #whatsapp-float-btn:hover {
      transform: scale(1.1);
    }
    #whatsapp-float-btn img {
      width: 35px;
      height: 35px;
    }
  `;
  document.head.appendChild(style);

  const btn = document.createElement('a');
  btn.id = 'whatsapp-float-btn';
  btn.href = `https://wa.me/${phoneNumber}`;
  btn.target = '_blank';
  
  // استفاده از آیکون استاندارد و مطمئن
  btn.innerHTML = `
    <img src="assets/js/WAsvg/cdnlogo.com_whatsapp-icon.svg" alt="WhatsApp">
  `;

  document.body.appendChild(btn);
})();
