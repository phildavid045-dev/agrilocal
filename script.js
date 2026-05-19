
document.addEventListener('DOMContentLoaded', function() {
   
    document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
        });
       
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
   
    
    document.querySelector('.btn-view-snacks')?.addEventListener('click', function() {
        alert('Snacks page coming soon!');
    });
   
    

    const hamburger = document.getElementById('hamburger');
        const nav       = document.getElementById('main-nav');
        if (hamburger && nav) {
            hamburger.addEventListener('click', function(e) {
                e.stopPropagation();
                hamburger.classList.toggle('active');
                nav.classList.toggle('open');
            });
            document.addEventListener('click', function(e) {
                if (!nav.contains(e.target) && !hamburger.contains(e.target)) {
                    hamburger.classList.remove('active');
                    nav.classList.remove('open');
                }
            });
        }
});