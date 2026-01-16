class CommentSystem {
    constructor() {
        this.currentPage = 1;
        this.isLoading = false;
        this.hasMore = true;
        this.initializeEventListeners();
        this.loadComments();
    }

    initializeEventListeners() {
        // Comment form submission
        document.getElementById('comment-form')?.addEventListener('submit', (e) => this.submitComment(e));
        
        // Load more comments
        document.getElementById('load-more-comments')?.addEventListener('click', () => this.loadMoreComments());
        
        // Comment sorting
        document.getElementById('comment-sort')?.addEventListener('change', (e) => this.sortComments(e));
        
        // Delegated event listeners for dynamic elements
        document.addEventListener('click', (e) => {
            // Like button
            if (e.target.closest('.like-comment-btn')) {
                this.likeComment(e.target.closest('.like-comment-btn'));
            }
            if (e.target.closest('.like-reply-btn')) {
                this.likeReply(e.target.closest('.like-reply-btn'));
            }
            
            // Reply button
            if (e.target.closest('.reply-comment-btn')) {
                this.toggleReplyForm(e.target.closest('.reply-comment-btn'));
            }
            
            // View replies button
            if (e.target.closest('.view-replies-btn')) {
                this.toggleReplies(e.target.closest('.view-replies-btn'));
            }
            
            // Comment actions
            if (e.target.closest('.comment-actions-btn')) {
                this.toggleActionsMenu(e.target.closest('.comment-actions-btn'));
            }
            
            // Edit comment
            if (e.target.closest('.edit-comment-btn')) {
                this.editComment(e.target.closest('.edit-comment-btn'));
            }
            
            // Delete comment
            if (e.target.closest('.delete-comment-btn')) {
                this.deleteComment(e.target.closest('.delete-comment-btn'));
            }
            
            // Pin comment
            if (e.target.closest('.pin-comment-btn')) {
                this.pinComment(e.target.closest('.pin-comment-btn'));
            }
        });
    }

    async loadComments(page = 1) {
        if (this.isLoading) return;
        
        this.isLoading = true;
        const sortSelect = document.getElementById('comment-sort');
        const sortValue = sortSelect ? sortSelect.value : 'recent';
        
        try {
            const response = await fetch('/api/comments?' + new URLSearchParams({
                commentable_type: document.getElementById('comment-form')?.dataset.commentableType,
                commentable_id: document.getElementById('comment-form')?.dataset.commentableId,
                sort: sortValue,
                page: page
            }));
            
            const data = await response.json();
            
            if (data.success) {
                if (page === 1) {
                    document.getElementById('comments-list').innerHTML = data.html;
                } else {
                    document.getElementById('comments-list').insertAdjacentHTML('beforeend', data.html);
                }
                
                this.currentPage = page;
                this.hasMore = data.comments.current_page < data.comments.last_page;
                
                if (!this.hasMore && document.getElementById('load-more-comments')) {
                    document.getElementById('load-more-comments').remove();
                }
            }
        } catch (error) {
            console.error('Error loading comments:', error);
            this.showToast('Error loading comments', 'error');
        } finally {
            this.isLoading = false;
        }
    }

    async submitComment(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        
        submitBtn.disabled = true;
        submitBtn.textContent = 'Posting...';
        
        try {
            const response = await fetch('/comments', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                    'Accept': 'application/json'
                },
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Clear form
                form.querySelector('textarea[name="content"]').value = '';
                
                // Add new comment to top
                const commentsContainer = document.getElementById('comments-container');
                if (commentsContainer) {
                    commentsContainer.insertAdjacentHTML('afterbegin', data.html);
                } else {
                    this.loadComments(1); // Reload first page
                }
                
                this.showToast('Comment posted successfully', 'success');
                
                // Update comment count
                this.updateCommentCount(1);
            } else {
                this.showErrors(data.errors);
            }
        } catch (error) {
            console.error('Error posting comment:', error);
            this.showToast('Error posting comment', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    }

    async likeComment(button) {
        const commentId = button.closest('.comment-item').dataset.commentId;
        
        try {
            const response = await fetch(`/comments/${commentId}/like`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                const icon = button.querySelector('i');
                const countSpan = button.querySelector('.likes-count');
                
                if (data.liked) {
                    icon.classList.add('text-red-600');
                    icon.classList.remove('text-gray-500');
                } else {
                    icon.classList.remove('text-red-600');
                    icon.classList.add('text-gray-500');
                }
                
                countSpan.textContent = data.likes_count;
            }
        } catch (error) {
            console.error('Error liking comment:', error);
        }
    }

    async editComment(button) {
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;
        const contentDiv = commentItem.querySelector('.comment-content p');
        const originalContent = contentDiv.textContent;
        
        // Replace with textarea
        const textarea = document.createElement('textarea');
        textarea.className = 'w-full px-3 py-2 border border-gray-300 rounded-lg';
        textarea.value = originalContent;
        textarea.rows = 3;
        
        contentDiv.parentNode.replaceChild(textarea, contentDiv);
        
        // Add buttons
        const buttonContainer = document.createElement('div');
        buttonContainer.className = 'mt-2 flex justify-end space-x-2';
        
        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'px-3 py-1 text-gray-600 hover:text-gray-800';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.onclick = () => {
            textarea.parentNode.replaceChild(contentDiv, textarea);
            buttonContainer.remove();
        };
        
        const saveBtn = document.createElement('button');
        saveBtn.type = 'button';
        saveBtn.className = 'px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700';
        saveBtn.textContent = 'Save';
        saveBtn.onclick = async () => {
            const newContent = textarea.value.trim();
            
            if (newContent && newContent !== originalContent) {
                try {
                    const response = await fetch(`/comments/${commentId}`, {
                        method: 'PUT',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ content: newContent })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        contentDiv.textContent = newContent;
                        textarea.parentNode.replaceChild(contentDiv, textarea);
                        buttonContainer.remove();
                        
                        // Add edited indicator
                        const editedSpan = document.createElement('span');
                        editedSpan.className = 'text-xs text-gray-500 italic';
                        editedSpan.textContent = ' (edited)';
                        contentDiv.parentNode.appendChild(editedSpan);
                    }
                } catch (error) {
                    console.error('Error updating comment:', error);
                }
            }
        };
        
        buttonContainer.appendChild(cancelBtn);
        buttonContainer.appendChild(saveBtn);
        textarea.parentNode.appendChild(buttonContainer);
    }

    async deleteComment(button) {
        if (!confirm('Are you sure you want to delete this comment?')) {
            return;
        }
        
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;
        
        try {
            const response = await fetch(`/comments/${commentId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                commentItem.remove();
                this.showToast('Comment deleted successfully', 'success');
                this.updateCommentCount(-1);
            }
        } catch (error) {
            console.error('Error deleting comment:', error);
            this.showToast('Error deleting comment', 'error');
        }
    }

    async pinComment(button) {
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;
        
        try {
            const response = await fetch(`/comments/${commentId}/pin`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showToast(data.message, 'success');
                this.loadComments(1); // Reload to reorder
            }
        } catch (error) {
            console.error('Error pinning comment:', error);
        }
    }

    toggleReplyForm(button) {
        const commentItem = button.closest('.comment-item');
        const replyForm = commentItem.querySelector('.reply-form');
        replyForm.classList.toggle('hidden');
    }

    toggleReplies(button) {
        const commentItem = button.closest('.comment-item');
        const repliesContainer = commentItem.querySelector('.replies-container');
        const icon = button.querySelector('i');
        
        repliesContainer.classList.toggle('hidden');
        icon.classList.toggle('fa-chevron-down');
        icon.classList.toggle('fa-chevron-up');
    }

    toggleActionsMenu(button) {
        const menu = button.nextElementSibling;
        menu.classList.toggle('hidden');
        
        // Close other open menus
        document.querySelectorAll('.comment-actions-menu:not(.hidden)').forEach(otherMenu => {
            if (otherMenu !== menu) {
                otherMenu.classList.add('hidden');
            }
        });
    }

    async sortComments(e) {
        this.loadComments(1);
    }

    loadMoreComments() {
        if (this.hasMore && !this.isLoading) {
            this.loadComments(this.currentPage + 1);
        }
    }

    updateCommentCount(change) {
        const countSpan = document.querySelector('h3 .text-gray-500');
        if (countSpan) {
            const currentCount = parseInt(countSpan.textContent.match(/\d+/)[0]);
            const newCount = currentCount + change;
            countSpan.textContent = `(${newCount})`;
        }
    }

    showToast(message, type = 'info') {
        // Create toast element
        const toast = document.createElement('div');
        toast.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg text-white z-50 transition-transform transform translate-x-full`;
        
        switch (type) {
            case 'success':
                toast.classList.add('bg-green-600');
                break;
            case 'error':
                toast.classList.add('bg-red-600');
                break;
            default:
                toast.classList.add('bg-blue-600');
        }
        
        toast.textContent = message;
        document.body.appendChild(toast);
        
        // Animate in
        setTimeout(() => {
            toast.classList.remove('translate-x-full');
        }, 10);
        
        // Remove after 3 seconds
        setTimeout(() => {
            toast.classList.add('translate-x-full');
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 3000);
    }

    showErrors(errors) {
        // Clear previous errors
        document.querySelectorAll('.error-message').forEach(el => el.remove());
        
        // Show new errors
        for (const field in errors) {
            const input = document.querySelector(`[name="${field}"]`);
            if (input) {
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message text-red-600 text-sm mt-1';
                errorDiv.textContent = errors[field][0];
                input.parentNode.appendChild(errorDiv);
            }
        }
    }
}

// Initialize comment system when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('comments-list')) {
        new CommentSystem();
    }
});