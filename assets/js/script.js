// assets/js/script.js

// دالة لعرض رسالة نجاح
function showSuccess(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success alert-dismissible fade show';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.querySelector('.main-content').prepend(alertDiv);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// دالة لعرض رسالة خطأ
function showError(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-danger alert-dismissible fade show';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.querySelector('.main-content').prepend(alertDiv);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// دالة لتأكيد الحذف
function confirmDelete(message) {
    return confirm(message || 'هل أنت متأكد من حذف هذا العنصر؟');
}

// دالة لتنسيق التاريخ
function formatDate(date) {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleDateString('ar-EG', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// دالة لتحميل البيانات عبر AJAX
function fetchData(url, callback) {
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (callback) callback(data);
        })
        .catch(error => {
            console.error('Error:', error);
            showError('حدث خطأ في تحميل البيانات');
        });
}

// تحديث الإحصائيات بشكل دوري
function refreshStats() {
    fetchData('../dashboard/get-stats.php', function(data) {
        // تحديث البطاقات الإحصائية
        document.querySelectorAll('.stat-card').forEach(card => {
            const title = card.querySelector('h6')?.textContent;
            if (title && data[title]) {
                card.querySelector('h2').textContent = data[title];
            }
        });
    });
}

// تحديث كل 30 ثانية
setInterval(refreshStats, 30000);

// دالة للبحث في الجدول
function searchTable(tableId, searchTerm) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const rows = table.getElementsByTagName('tr');
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        let found = false;
        const cells = row.getElementsByTagName('td');
        for (let j = 0; j < cells.length; j++) {
            const cell = cells[j];
            if (cell.textContent.toLowerCase().includes(searchTerm.toLowerCase())) {
                found = true;
                break;
            }
        }
        row.style.display = found ? '' : 'none';
    }
}

// دالة لتصدير البيانات إلى Excel
function exportToExcel(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const wb = XLSX.utils.table_to_book(table, { sheet: "Sheet1" });
    XLSX.writeFile(wb, filename || 'export.xlsx');
}

// دالة لطباعة الصفحة
function printPage() {
    window.print();
}

// دالة للتمرير للأعلى
function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// تفعيل التمرير للأعلى عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    // إضافة زر للتمرير للأعلى
    const scrollBtn = document.createElement('button');
    scrollBtn.className = 'btn btn-primary rounded-circle position-fixed';
    scrollBtn.style.cssText = `
        bottom: 20px;
        right: 20px;
        width: 50px;
        height: 50px;
        display: none;
        z-index: 999;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    `;
    scrollBtn.innerHTML = '<i class="bi bi-arrow-up fs-4"></i>';
    scrollBtn.onclick = scrollToTop;
    document.body.appendChild(scrollBtn);
    
    // إظهار/إخفاء الزر عند التمرير
    window.addEventListener('scroll', function() {
        if (window.scrollY > 300) {
            scrollBtn.style.display = 'block';
        } else {
            scrollBtn.style.display = 'none';
        }
    });
});

// دالة لتفعيل tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});