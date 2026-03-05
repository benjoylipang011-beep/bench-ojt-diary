// Settings page AJAX functionality
class SettingsManager {
    constructor() {
        this.initializeEventListeners();
    }
    
    initializeEventListeners() {
        // Real-time form validation
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('blur', this.validateField.bind(this));
        });
        
        // Auto-save for certain fields (like bio)
        const bioField = document.getElementById('bio');
        if (bioField) {
            let saveTimeout;
            bioField.addEventListener('input', () => {
                clearTimeout(saveTimeout);
                saveTimeout = setTimeout(() => {
                    this.autoSaveField('bio', bioField.value);
                }, 1000);
            });
        }
    }
    
    validateField(e) {
        const field = e.target;
        const value = field.value.trim();
        const type = field.type;
        const name = field.name;
        
        let isValid = true;
        let errorMessage = '';
        
        switch (name) {
            case 'email':
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                isValid = emailRegex.test(value);
                errorMessage = isValid ? '' : 'Please enter a valid email address';
                break;
                
            case 'new_password':
                isValid = value.length >= 8;
                errorMessage = isValid ? '' : 'Password must be at least 8 characters long';
                break;
                
            case 'confirm_password':
                const newPassword = document.getElementById('new_password')?.value;
                isValid = value === newPassword;
                errorMessage = isValid ? '' : 'Passwords do not match';
                break;
                
            case 'phone':
                const phoneRegex = /^[\+]?[1-9][\d]{0,14}$/;
                isValid = !value || phoneRegex.test(value.replace(/[\s\-\(\)]/g, ''));
                errorMessage = isValid ? '' : 'Please enter a valid phone number';
                break;
        }
        
        this.updateFieldValidation(field, isValid, errorMessage);
        return isValid;
    }
    
    updateFieldValidation(field, isValid, message) {
        const formGroup = field.closest('.form-group');
        const existingError = formGroup.querySelector('.field-error');
        
        if (existingError) {
            existingError.remove();
        }
        
        field.classList.remove('is-invalid', 'is-valid');
        
        if (message) {
            field.classList.add('is-invalid');
            const errorDiv = document.createElement('div');
            errorDiv.className = 'field-error';
            errorDiv.style.color = '#ef4444';
            errorDiv.style.fontSize = '12px';
            errorDiv.style.marginTop = '4px';
            errorDiv.innerHTML = `<i data-lucide="alert-circle" style="width: 12px; height: 12px;"></i> ${message}`;
            formGroup.appendChild(errorDiv);
            lucide.createIcons();
        } else if (value) {
            field.classList.add('is-valid');
        }
    }
    
    async autoSaveField(fieldName, value) {
        try {
            const response = await fetch('ajax/update_field.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    field: fieldName,
                    value: value
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showToast('Changes saved', 'success');
            }
        } catch (error) {
            console.error('Auto-save failed:', error);
        }
    }
    
    showToast(message, type = 'info') {
        // Remove existing toasts
        const existingToasts = document.querySelectorAll('.toast');
        existingToasts.forEach(toast => toast.remove());
        
        // Create toast
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i data-lucide="${type === 'success' ? 'check-circle' : 'info'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        // Add styles
        toast.style.position = 'fixed';
        toast.style.bottom = '20px';
        toast.style.right = '20px';
        toast.style.padding = '12px 16px';
        toast.style.borderRadius = '8px';
        toast.style.backgroundColor = type === 'success' ? '#22c55e' : '#3b82f6';
        toast.style.color = 'white';
        toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        toast.style.zIndex = '9999';
        toast.style.animation = 'slideInRight 0.3s ease';
        
        document.body.appendChild(toast);
        lucide.createIcons();
        
        // Remove after 3 seconds
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', () => {
    window.settingsManager = new SettingsManager();
});