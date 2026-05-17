// Global state
let userSelected = new Set();
let benefitSelected = new Set();
let isUserMultiMode = false;
let isBenefitMultiMode = false;
let currentUserFilter = 'all';
let users = [];
let benefits = [];
let currentEditingUser = null;
let currentEditingBenefit = null;
let bulkEditMode = false;

// USER ELEMENTS
const userElements = {
    panel: document.getElementById('usersPanel'),
    toggle: document.getElementById('multiModeToggle'),
    controls: document.getElementById('multiModeControls'),
    list: document.getElementById('usersList'),
    filter: document.getElementById('userFilter'),
    sort: document.getElementById('userSort'),
    search: document.getElementById('userSearch'),
    count: document.getElementById('userCount'),
    selectAll: document.getElementById('selectAllBtn'),
    clearAll: document.getElementById('clearAllBtn'),
    editSelected: document.getElementById('editSelectedUsersBtn'),
    deleteSelected: document.getElementById('deleteSelectedUsersBtn'),
    exportBtn: document.getElementById('exportUsersBtn'),
    countEl: document.getElementById('selectedCount'),
};

// BENEFIT ELEMENTS
const benefitElements = {
    panel: document.querySelector('.benefits-panel'),
    list: document.getElementById('benefitsList'),
    sort: document.getElementById('benefitSort'),
    search: document.getElementById('benefitSearch'),
    count: document.getElementById('benefitCount'),
    toggle: document.getElementById('benefitMultiToggle'),
    controls: document.getElementById('benefitMultiControls'),
    selectAll: document.getElementById('benefitSelectAll'),
    clearAll: document.getElementById('benefitClearAll'),
    notifyAllAvailable: document.getElementById('notifyAllAvailableBtn'),
    statusAllAvailable: document.getElementById('statusAllAvailable'),
    statusAllUnavailable: document.getElementById('statusAllUnavailable'),
    editSelected: document.getElementById('editSelectedBenefitsBtn'),
    deleteSelected: document.getElementById('deleteSelectedBenefitsBtn'),
    countEl: document.getElementById('benefitSelectedCount'),
    multiNotice: document.getElementById('multiUserNotice'),
    noticeCount: document.getElementById('noticeCount')
};

// FORM ELEMENTS
const userModal = document.getElementById('userModal');
const userForm = document.getElementById('userForm');
const userModalTitle = document.getElementById('userModalTitle');
const closeUserModal = document.getElementById('closeUserModal');
const cancelUserBtn = document.getElementById('cancelUserBtn');

const benefitModal = document.getElementById('benefitModal');
const benefitForm = document.getElementById('benefitForm');
const benefitModalTitle = document.getElementById('benefitModalTitle');
const closeBenefitModal = document.getElementById('closeBenefitModal');
const cancelBenefitBtn = document.getElementById('cancelBenefitBtn');

// USER DASHBOARD MODAL
const userDashboardModal = document.getElementById('userDashboardModal');
const userDashboardTitle = document.getElementById('userDashboardTitle');
const userDashboardContent = document.getElementById('userDashboardContent');
const closeUserDashboardModal = document.getElementById('closeUserDashboardModal');

// User Dashboard Functions
function openUserDashboardModalFunc(userId) {
    const user = document.querySelector(`[data-user="${userId}"]`);
    if (!user) return;
    
    const userName = user.querySelector('h3').textContent;
    const userType = user.dataset.type;
    const userIdNum = user.dataset.id;
    
    // Count available benefits
    let availableCount = 0;
    let totalCount = 0;
    benefits.forEach(benefit => {
        const benefitType = benefit.dataset.type;
        const matchUser = benefitType === 'all' || benefitType === userType;
        if (matchUser && benefit.style.display !== 'none') {
            totalCount++;
            if (benefit.dataset.status === 'available') availableCount++;
        }
    });
    
    // Update modal title and header
    userDashboardTitle.textContent = `${userName} (${userType.toUpperCase()}) - ID: ${userIdNum}`;
    
    // Build enhanced content
    let benefitsListHTML = `
        <div class="user-header">
            <h4>📊 Benefits Summary: <span class="available-count">${availableCount}</span>/${totalCount} Available</h4>
        </div>
    `;
    
    benefits.forEach(benefit => {
        const benefitType = benefit.dataset.type;
        const matchUser = benefitType === 'all' || benefitType === userType;
        
        if (matchUser && benefit.style.display !== 'none') {
            const bName = benefit.querySelector('h3').textContent;
            const bDesc = benefit.querySelector('p').textContent;
            const bDates = benefit.querySelector('.benefit-dates')?.textContent || '';
            const bStatus = benefit.dataset.status;
            
            benefitsListHTML += `
                <div class="dashboard-benefit-item status-${bStatus}">
                    <div class="benefit-name">${bName}</div>
                    <div class="benefit-desc">${bDesc}</div>
                    <div class="benefit-dates">${bDates}</div>
                    <div class="benefit-status-badge">${bStatus === 'available' ? '✅ Available' : '❌ Unavailable'}</div>
                </div>
            `;
        }
    });
    
    if (totalCount === 0) {
        benefitsListHTML += '<p>No benefits available for this user type.</p>';
    }
    
    userDashboardContent.innerHTML = benefitsListHTML;
    userDashboardModal.classList.add('show');
}

window.openUserDashboard = openUserDashboardModalFunc;

function closeUserDashboardModalFunc() {
    userDashboardModal.classList.remove('show');
}

// Utility Functions
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    }, 3500);
}

function openUserModal(userCard = null) {
    currentEditingUser = userCard;
    if (userCard) {
        userModalTitle.textContent = '✏️ Edit User';
        document.getElementById('userName').value = userCard.querySelector('h3').textContent;
        document.getElementById('userType').value = userCard.dataset.type;
    }
    userModal.classList.add('show');
}

function closeUserModalFunc() {
    userModal.classList.remove('show');
    currentEditingUser = null;
    userForm.reset();
}

function openBenefitModal(benefitCard = null) {
    currentEditingBenefit = benefitCard;
    if (benefitCard) {
        benefitModalTitle.textContent = '✏️ Edit Benefit';
        document.getElementById('benefitName').value = benefitCard.querySelector('h3').textContent;
        document.getElementById('benefitType').value = benefitCard.dataset.type;
        document.getElementById('benefitDesc').value = benefitCard.querySelector('p').textContent;
        document.getElementById('benefitDates').value = benefitCard.querySelector('.benefit-dates')?.textContent || '';
    } else {
        benefitModalTitle.textContent = '➕ Add New Benefit';
        benefitForm.reset();
    }
    benefitModal.classList.add('show');
}

function closeBenefitModalFunc() {
    benefitModal.classList.remove('show');
    currentEditingBenefit = null;
    benefitForm.reset();
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    users = Array.from(document.querySelectorAll('[data-user]'));
    benefits = Array.from(document.querySelectorAll('.benefit-item'));
    initUserEvents();
    initBenefitEvents();
    initFormEvents();
    updateUserCount();
    updateBenefitCount();
    syncBenefitFilterWithUserFilter();
});

// FORM EVENT HANDLERS
function initFormEvents() {
    userForm.addEventListener('submit', (e) => {
        e.preventDefault();
        handleUserFormSubmit();
    });
    closeUserModal.addEventListener('click', closeUserModalFunc);
    cancelUserBtn.addEventListener('click', closeUserModalFunc);
    
    benefitForm.addEventListener('submit', (e) => {
        e.preventDefault();
        handleBenefitFormSubmit();
    });
    closeBenefitModal.addEventListener('click', closeBenefitModalFunc);
    cancelBenefitBtn.addEventListener('click', closeBenefitModalFunc);
    
    window.addEventListener('click', (e) => {
        if (e.target === userModal) closeUserModalFunc();
        if (e.target === benefitModal) closeBenefitModalFunc();
    });
}

function handleUserFormSubmit() {
    const name = document.getElementById('userName').value.trim();
    const type = document.getElementById('userType').value;

    if (!name || !type) {
        showToast('⚠️ Please fill all required fields', 'warning');
        return;
    }

    if (currentEditingUser) {
        currentEditingUser.querySelector('h3').textContent = name;
        currentEditingUser.querySelector('.avatar').textContent = name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0,2);
        currentEditingUser.dataset.type = type;
        showToast(`✅ "${name}" updated successfully`);
    }
    
    closeUserModalFunc();
}

function handleBenefitFormSubmit() {
    const name = document.getElementById('benefitName').value.trim();
    const type = document.getElementById('benefitType').value;
    const desc = document.getElementById('benefitDesc').value.trim();
    const dates = document.getElementById('benefitDates').value.trim();

    if (!name || !type || !desc || !dates) {
        showToast('⚠️ Please fill all required fields', 'warning');
        return;
    }

    if (currentEditingBenefit) {
        currentEditingBenefit.querySelector('h3').textContent = name;
        currentEditingBenefit.querySelector('p').textContent = desc;
        currentEditingBenefit.querySelector('.benefit-dates').textContent = dates;
        currentEditingBenefit.dataset.type = type;
        showToast(`✅ "${name}" updated successfully`);
    }
    
    closeBenefitModalFunc();
}

// USER EVENT HANDLERS
function toggleUserMultiMode() {
    isUserMultiMode = !isUserMultiMode;
    const panel = userElements.panel;
    if (isUserMultiMode) {
        panel.classList.add('multi-mode');
        userElements.controls.classList.add('show');
    } else {
        panel.classList.remove('multi-mode');
        userElements.controls.classList.remove('show');
        clearAllUsers();
    }
}

function initUserEvents() {
    userElements.toggle.addEventListener('click', toggleUserMultiMode);
    userElements.selectAll.addEventListener('click', selectAllUsers);
    userElements.clearAll.addEventListener('click', clearAllUsers);
    userElements.editSelected.addEventListener('click', editSelectedUsers);
    userElements.deleteSelected.addEventListener('click', deleteSelectedUsers);
    userElements.exportBtn.addEventListener('click', exportUsersCSV);
    userElements.filter.addEventListener('change', (e) => {
        currentUserFilter = e.target.value;
        filterUsers();
        syncBenefitFilterWithUserFilter();
    });
    userElements.sort.addEventListener('change', sortUsers);
    
    const debouncedSearch = debounce(searchUsers, 300);
    userElements.search.addEventListener('input', debouncedSearch);

    userElements.list.addEventListener('click', handleUserClick);
}

function handleUserClick(e) {
    const card = e.target.closest('.item-card[data-user]');
    const editBtn = e.target.closest('.user-edit-btn');
    const deleteBtn = e.target.closest('.user-delete-btn');

    if (editBtn) {
        e.stopPropagation();
        editSingleUser(editBtn.dataset.user);
    } else if (deleteBtn) {
        e.stopPropagation();
        deleteSingleUser(deleteBtn.dataset.user);
    } else if (card && !isUserMultiMode) {
        e.stopPropagation();
        openUserDashboardModalFunc(card.dataset.user);
    }
}

function selectAllUsers() {
    const visibleUsers = getVisibleUsers();
    visibleUsers.forEach(card => {
        const userId = card.dataset.user;
        userSelected.add(userId);
        card.classList.add('selected');
    });
    updateUserSelectionCount();
}

function clearAllUsers() {
    userSelected.clear();
    document.querySelectorAll('[data-user]').forEach(c => c.classList.remove('selected'));
    updateUserSelectionCount();
}

function editSelectedUsers() {
    if (userSelected.size === 0) {
        showToast('⚠️ Please select users first', 'warning');
        return;
    }
    showToast('ℹ️ Select a user to edit individually');
}

function deleteSelectedUsers() {
    if (userSelected.size === 0) {
        showToast('⚠️ Please select users first', 'warning');
        return;
    }
    if (confirm(`Delete ${userSelected.size} selected users permanently?`)) {
        getSelectedUsers().forEach(user => user.remove());
        users = Array.from(document.querySelectorAll('[data-user]'));
        userSelected.clear();
        updateUserCount();
        updateUserSelectionCount();
        showToast(`🗑️ Users deleted`);
    }
}

function getSelectedUsers() {
    return Array.from(document.querySelectorAll('[data-user]')).filter(user => 
        userSelected.has(user.dataset.user) && user.style.display !== 'none'
    );
}

function editSingleUser(userId) {
    const user = document.querySelector(`[data-user="${userId}"]`);
    if (user) {
        openUserModal(user);
    }
}

function deleteSingleUser(userId) {
    if (confirm(`Delete this user permanently?`)) {
        const user = document.querySelector(`[data-user="${userId}"]`);
        if (user) user.remove();
        users = Array.from(document.querySelectorAll('[data-user]'));
        if (userSelected.has(userId)) userSelected.delete(userId);
        updateUserCount();
        updateUserSelectionCount();
        showToast(`🗑️ User deleted`);
    }
}

function exportUsersCSV() {
    let csv = 'Name,ID,Type\n';
    document.querySelectorAll('[data-user]').forEach(user => {
        const name = user.querySelector('h3').textContent;
        const id = user.dataset.id;
        const type = user.dataset.type;
        csv += `"${name}","${id}","${type}"\n`;
    });
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `users_${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
    window.URL.revokeObjectURL(url);
    showToast('📊 Users exported successfully!');
}

function updateUserSelectionCount() {
    userElements.countEl.textContent = `${userSelected.size} selected`;
}

function getVisibleUsers() {
    return Array.from(document.querySelectorAll('[data-user]')).filter(user => 
        user.style.display !== 'none'
    );
}

function searchUsers() {
    const query = userElements.search.value.toLowerCase();
    users.forEach(user => {
        const name = user.querySelector('h3').textContent.toLowerCase();
        const id = user.dataset.id?.toLowerCase() || '';
        const visible = name.includes(query) || id.includes(query);
        user.style.display = visible ? 'flex' : 'none';
    });
    updateUserCount();
}

function filterUsers() {
    const filter = currentUserFilter;
    users.forEach(user => {
        const type = user.dataset.type;
        const matchesFilter = filter === 'all' || type === filter;
        user.style.display = matchesFilter ? 'flex' : 'none';
    });
    updateUserCount();
}

function sortUsers() {
    const sort = userElements.sort.value;
    const visibleUsers = getVisibleUsers();
    
    const sorted = [...visibleUsers].sort((a, b) => {
        if (sort === 'name-asc') return a.querySelector('h3').textContent.localeCompare(b.querySelector('h3').textContent);
        if (sort === 'name-desc') return b.querySelector('h3').textContent.localeCompare(a.querySelector('h3').textContent);
        if (sort === 'id-asc') return (a.dataset.id || '').localeCompare(b.dataset.id || '');
        if (sort === 'id-desc') return (b.dataset.id || '').localeCompare(a.dataset.id || '');
        return 0;
    });
    
    sorted.forEach(user => {
        if (user.parentNode === userElements.list) {
            userElements.list.appendChild(user);
        }
    });
}

function updateUserCount() {
    const visible = getVisibleUsers().length;
    userElements.count.textContent = visible;
}

// BENEFIT EVENT HANDLERS
function initBenefitEvents() {
    benefitElements.toggle.addEventListener('click', toggleBenefitMultiMode);
    benefitElements.selectAll.addEventListener('click', selectAllBenefits);
    benefitElements.clearAll.addEventListener('click', clearAllBenefits);
    benefitElements.notifyAllAvailable.addEventListener('click', notifyAllAvailableBenefits);
    benefitElements.statusAllAvailable.addEventListener('click', () => setAllBenefitsStatus('available'));
    benefitElements.statusAllUnavailable.addEventListener('click', () => setAllBenefitsStatus('unavailable'));
    benefitElements.editSelected.addEventListener('click', editSelectedBenefits);
    benefitElements.deleteSelected.addEventListener('click', deleteSelectedBenefits);
    benefitElements.sort.addEventListener('change', sortBenefits);

    const debouncedBenefitSearch = debounce(searchBenefits, 300);
    benefitElements.search.addEventListener('input', debouncedBenefitSearch);

    document.getElementById('addBenefitBtn').addEventListener('click', () => openBenefitModal());
    document.getElementById('benefitsList').addEventListener('click', handleBenefitClick);
    
    closeUserDashboardModal.addEventListener('click', closeUserDashboardModalFunc);
    window.addEventListener('click', (e) => {
        if (e.target === userDashboardModal) closeUserDashboardModalFunc();
    });
}

function syncBenefitFilterWithUserFilter() {
    filterBenefits();
}

function notifyAllAvailableBenefits() {
    const availableBenefits = getVisibleBenefits().filter(b => b.dataset.status === 'available');
    const userCount = userSelected.size || 1;
    const total = availableBenefits.length * userCount;
    showToast(`🔔 ${total} available benefits notified to ${userCount} user(s)`);
}

function toggleBenefitMultiMode() {
    isBenefitMultiMode = !isBenefitMultiMode;
    const panel = benefitElements.panel;
    if (isBenefitMultiMode) {
        panel.classList.add('multi-mode');
        benefitElements.controls.classList.add('show');
    } else {
        panel.classList.remove('multi-mode');
        benefitElements.controls.classList.remove('show');
        clearAllBenefits();
    }
    updateBenefitSelectionCount();
}

function handleBenefitClick(e) {
    const dropdown = e.target.closest('.status-dropdown');
    const option = e.target.closest('.dropdown-option');
    const notifyBtn = e.target.closest('.notify-btn');
    const editBtn = e.target.closest('.edit-btn');
    const deleteBtn = e.target.closest('.delete-btn');

    if (dropdown && !e.target.closest('.dropdown-menu')) {
        e.stopPropagation();
        toggleDropdown(dropdown);
    } else if (option) {
        e.stopPropagation();
        setBenefitStatus(dropdown.closest('.status-dropdown'), option.dataset.status, true);
    } else if (notifyBtn) {
        e.stopPropagation();
        notifyBenefit(notifyBtn.dataset.benefit);
    } else if (editBtn) {
        e.stopPropagation();
        const benefit = editBtn.closest('.benefit-item');
        openBenefitModal(benefit);
    } else if (deleteBtn) {
        e.stopPropagation();
        const benefit = deleteBtn.closest('.benefit-item');
        deleteSingleBenefit(deleteBtn.dataset.benefit, benefit);
    }
}

function selectAllBenefits() {
    const visibleBenefits = getVisibleBenefits();
    visibleBenefits.forEach(card => {
        const benefitId = card.dataset.benefit;
        benefitSelected.add(benefitId);
        card.classList.add('selected');
    });
    updateBenefitSelectionCount();
}

function clearAllBenefits() {
    benefitSelected.clear();
    document.querySelectorAll('.benefit-item').forEach(c => c.classList.remove('selected'));
    updateBenefitSelectionCount();
}

function editSelectedBenefits() {
    if (benefitSelected.size === 0) {
        showToast('⚠️ Please select benefits first', 'warning');
        return;
    }
    showToast('ℹ️ Select a benefit to edit individually');
}

function deleteSelectedBenefits() {
    if (benefitSelected.size === 0) {
        showToast('⚠️ Please select benefits first', 'warning');
        return;
    }
    if (confirm(`Delete ${benefitSelected.size} selected benefits permanently?`)) {
        getSelectedBenefits().forEach(benefit => benefit.remove());
        benefits = Array.from(document.querySelectorAll('.benefit-item'));
        benefitSelected.clear();
        updateBenefitCount();
        updateBenefitSelectionCount();
        showToast(`🗑️ Benefits deleted`);
    }
}

function getSelectedBenefits() {
    return Array.from(document.querySelectorAll('.benefit-item')).filter(benefit => 
        benefitSelected.has(benefit.dataset.benefit) && benefit.style.display !== 'none'
    );
}

function setAllBenefitsStatus(status) {
    const visibleBenefits = getVisibleBenefits();
    visibleBenefits.forEach(benefit => {
        const dropdown = benefit.querySelector('.status-dropdown');
        setBenefitStatus(dropdown, status, false);
    });
    showToast(`✅ All ${visibleBenefits.length} benefits set to ${status.toUpperCase()}`);
}

function getVisibleBenefits() {
    return Array.from(document.querySelectorAll('.benefit-item')).filter(benefit => 
        benefit.style.display !== 'none'
    );
}

function deleteSingleBenefit(benefitId, benefitCard) {
    if (confirm(`Delete this benefit permanently?`)) {
        if (benefitCard) benefitCard.remove();
        benefits = Array.from(document.querySelectorAll('.benefit-item'));
        if (benefitSelected.has(benefitId)) benefitSelected.delete(benefitId);
        updateBenefitCount();
        updateBenefitSelectionCount();
        showToast(`🗑️ Benefit deleted`);
    }
}

function notifyBenefit(benefitId) {
    const userCount = userSelected.size || 1;
    showToast(`🔔 "${benefitId}" notified to ${userCount} user(s)`);
}

function updateBenefitSelectionCount() {
    benefitElements.countEl.textContent = `${benefitSelected.size} selected`;
}

function searchBenefits() {
    const query = benefitElements.search.value.toLowerCase();
    benefits.forEach(benefit => {
        const name = benefit.querySelector('h3').textContent.toLowerCase();
        const visible = name.includes(query);
        benefit.style.display = visible ? 'flex' : 'none';
    });
    updateBenefitCount();
}

function filterBenefits() {
    const filter = currentUserFilter;
    benefits.forEach(benefit => {
        const type = benefit.dataset.type;
        const matchesFilter = filter === 'all' || type === 'all' || type === filter;
        benefit.style.display = matchesFilter ? 'flex' : 'none';
    });
    updateBenefitCount();
}

function sortBenefits() {
    const sort = benefitElements.sort.value;
    const allBenefits = Array.from(benefitElements.list.querySelectorAll('.benefit-item'));
    
    const sorted = allBenefits.sort((a, b) => {
        const aVisible = a.style.display !== 'none';
        const bVisible = b.style.display !== 'none';
        
        if (aVisible !== bVisible) return bVisible - aVisible;
        if (!aVisible) return 0;
        
        if (sort === 'name-asc') return a.querySelector('h3').textContent.localeCompare(b.querySelector('h3').textContent);
        if (sort === 'name-desc') return b.querySelector('h3').textContent.localeCompare(a.querySelector('h3').textContent);
        return 0;
    });
    
    sorted.forEach(benefit => {
        benefitElements.list.appendChild(benefit);
    });
}

function updateBenefitCount() {
    const visible = getVisibleBenefits().length;
    benefitElements.count.textContent = visible;
}

// STATUS DROPDOWN FUNCTIONS
function toggleDropdown(dropdown) {
    const menu = dropdown.nextElementSibling;
    closeAllDropdowns();
    dropdown.classList.add('active');
    menu.classList.add('show');
    dropdown.querySelector('.dropdown-arrow').classList.add('open');
}

function closeAllDropdowns() {
    document.querySelectorAll('.status-dropdown').forEach(dropdown => {
        dropdown.classList.remove('active');
        dropdown.querySelector('.dropdown-arrow').classList.remove('open');
    });
    document.querySelectorAll('.dropdown-menu').forEach(menu => menu.classList.remove('show'));
}

function setBenefitStatus(dropdown, status, showToastFlag = true) {
    const benefitItem = dropdown.closest('.benefit-item');
    const statusText = dropdown.querySelector('span');
    const statusIcon = dropdown.querySelector('.status-icon');
    
    dropdown.dataset.status = status;
    dropdown.className = `status-dropdown status-${status} active`;
    statusText.textContent = status.charAt(0).toUpperCase() + status.slice(1);
    
    if (status === 'available') statusIcon.style.background = '#4caf50';
    if (status === 'unavailable') statusIcon.style.background = '#f44336';
    
    benefitItem.dataset.status = status;
    if (showToastFlag) {
        showToast(`✅ Status updated to ${status.toUpperCase()}`);
    }
}

// Close dropdowns on outside click
document.addEventListener('click', (e) => {
    if (!e.target.closest('.benefit-status')) {
        closeAllDropdowns();
    }
});
