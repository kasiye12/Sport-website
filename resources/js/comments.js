class CommentSystem {
    constructor() {
        this.csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        this.setupEventListeners();
    }

    setupEventListeners() {
        // Comment form submission
        document.querySelectorAll('.comment-form').forEach(form => {
            form.addEventListener('submit', this.handleCommentSubmit.bind(this));
        });

        // Reply form submission
        document.querySelectorAll('.reply-comment-form').forEach(form => {
            form.addEventListener('submit', this.handleReplySubmit.bind(this));
        });

        // Like buttons
        document.querySelectorAll('.like-comment-btn').forEach(btn => {
            btn.addEventListener('click', this.handleLike.bind(this));
        });

        // Reply buttons
        document.querySelectorAll('.reply-comment-btn').forEach(btn => {
            btn.addEventListener('click', this.toggleReplyForm.bind(this));
        });

        // View replies buttons
        document.querySelectorAll('.view-replies-btn').forEach(btn => {
            btn.addEventListener('click', this.toggleReplies.bind(this));
        });

        // Action menu buttons
        document.querySelectorAll('.comment-actions-btn').forEach(btn => {
            btn.addEventListener('click', this.toggleActionsMenu.bind(this));
        });

        // Edit comment
        document.querySelectorAll('.edit-comment-btn').forEach(btn => {
            btn.addEventListener('click', this.handleEdit.bind(this));
        });

        // Delete comment
        document.querySelectorAll('.delete-comment-btn').forEach(btn => {
            btn.addEventListener('click', this.handleDelete.bind(this));
        });

        // Pin comment
        document.querySelectorAll('.pin-comment-btn').forEach(btn => {
            btn.addEventListener('click', this.handlePin.bind(this));
        });
    }

    async handleCommentSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken,
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                // Clear form
                form.reset();
                
                // Add new comment to the list
                if (data.html) {
                    const commentsContainer = document.querySelector('#comments-container');
                    if (commentsContainer) {
                        commentsContainer.insertAdjacentHTML('afterbegin', data.html);
                    }
                }
                
                // Show success message
                this.showAlert('Comment posted successfully!', 'success');
                
                // Refresh comments count
                this.updateCommentsCount();
            } else {
                this.showAlert(data.message || 'Error posting comment', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('Network error. Please try again.', 'error');
        }
    }

    async handleReplySubmit(e) {
        e.preventDefault();
        const form = e.target;
        const parentId = form.dataset.parentId;
        const formData = new FormData(form);
        
        // Add parent_id to form data
        if (!formData.has('parent_id')) {
            formData.append('parent_id', parentId);
        }

        try {
            const response = await fetch('/comments', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken,
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                // Clear form
                form.reset();
                
                // Hide reply form
                form.closest('.reply-form').classList.add('hidden');
                
                // Add reply to the list
                if (data.html) {
                    const repliesContainer = form.closest('.comment-item').querySelector('.replies-container');
                    if (repliesContainer) {
                        repliesContainer.insertAdjacentHTML('beforeend', data.html);
                        repliesContainer.classList.remove('hidden');
                    }
                }
                
                // Update reply count
                const viewRepliesBtn = form.closest('.comment-item').querySelector('.view-replies-btn');
                if (viewRepliesBtn) {
                    const countSpan = viewRepliesBtn.querySelector('.reply-count');
                    const currentCount = parseInt(countSpan.textContent) || 0;
                    countSpan.textContent = `${currentCount + 1} replies`;
                }
                
                this.showAlert('Reply posted successfully!', 'success');
            } else {
                this.showAlert(data.message || 'Error posting reply', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('Network error. Please try again.', 'error');
        }
    }

    async handleLike(e) {
        const button = e.currentTarget;
        const commentId = button.closest('.comment-item').dataset.commentId;
        const isLiked = button.dataset.liked === 'true';

        try {
            const response = await fetch(`/comments/${commentId}/like`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            });

            const data = await response.json();

            if (data.success) {
                // Update like count
                const likesCount = button.querySelector('.likes-count');
                if (likesCount) {
                    likesCount.textContent = data.likes_count;
                }
                
                // Update icon and liked state
                const icon = button.querySelector('i');
                if (data.liked) {
                    icon.classList.add('text-red-600');
                    button.dataset.liked = 'true';
                } else {
                    icon.classList.remove('text-red-600');
                    button.dataset.liked = 'false';
                }
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('Error liking comment', 'error');
        }
    }

    async handleEdit(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;
        const contentDiv = commentItem.querySelector('.comment-content p');
        const currentContent = contentDiv.textContent.trim();

        const newContent = prompt('Edit your comment:', currentContent);
        
        if (newContent !== null && newContent !== currentContent) {
            try {
                const response = await fetch(`/comments/${commentId}`, {
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ content: newContent })
                });

                const data = await response.json();

                if (data.success) {
                    contentDiv.textContent = newContent;
                    
                    // Show edited indicator
                    const editedSpan = commentItem.querySelector('.comment-content span');
                    if (!editedSpan) {
                        contentDiv.insertAdjacentHTML('afterend', '<span class="text-xs text-gray-500 italic">(edited)</span>');
                    }
                    
                    this.showAlert('Comment updated successfully!', 'success');
                } else {
                    this.showAlert(data.message || 'Error updating comment', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                this.showAlert('Network error. Please try again.', 'error');
            }
        }
    }

    async handleDelete(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;

        if (!confirm('Are you sure you want to delete this comment?')) {
            return;
        }

        try {
            const response = await fetch(`/comments/${commentId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken,
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            if (data.success) {
                // Remove comment from DOM
                commentItem.remove();
                
                // Update comments count
                this.updateCommentsCount();
                
                this.showAlert('Comment deleted successfully!', 'success');
            } else {
                this.showAlert(data.message || 'Error deleting comment', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('Network error. Please try again.', 'error');
        }
    }

    async handlePin(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;

        try {
            const response = await fetch(`/comments/${commentId}/pin`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken,
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            if (data.success) {
                // Toggle pinned styling
                if (data.pinned) {
                    commentItem.classList.add('border-yellow-300', 'bg-yellow-50');
                    commentItem.querySelector('.comment-actions-menu').classList.add('hidden');
                    button.innerHTML = '<i class="fas fa-thumbtack mr-2"></i>Unpin';
                } else {
                    commentItem.classList.remove('border-yellow-300', 'bg-yellow-50');
                    commentItem.querySelector('.comment-actions-menu').classList.add('hidden');
                    button.innerHTML = '<i class="fas fa-thumbtack mr-2"></i>Pin';
                }
                
                this.showAlert(data.message, 'success');
            } else {
                this.showAlert(data.message || 'Error pinning comment', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('Network error. Please try again.', 'error');
        }
    }

    toggleReplyForm(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const replyForm = commentItem.querySelector('.reply-form');
        replyForm.classList.toggle('hidden');
    }

    toggleReplies(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const repliesContainer = commentItem.querySelector('.replies-container');
        const icon = button.querySelector('i');
        
        repliesContainer.classList.toggle('hidden');
        
        if (repliesContainer.classList.contains('hidden')) {
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        } else {
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        }
    }

    toggleActionsMenu(e) {
        e.stopPropagation();
        const button = e.currentTarget;
        const menu = button.nextElementSibling;
        menu.classList.toggle('hidden');
        
        // Close other open menus
        document.querySelectorAll('.comment-actions-menu').forEach(otherMenu => {
            if (otherMenu !== menu && !otherMenu.classList.contains('hidden')) {
                otherMenu.classList.add('hidden');
            }
        });
    }

    updateCommentsCount() {
        const countElements = document.querySelectorAll('[data-comments-count]');
        if (countElements.length > 0) {
            // This would typically make an API call to get updated count
            // For now, we'll just increment/decrement locally
            countElements.forEach(el => {
                let count = parseInt(el.textContent) || 0;
                el.textContent = count + 1;
            });
        }
    }

    showAlert(message, type = 'info') {
        // Create alert element
        const alert = document.createElement('div');
        alert.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 ${
            type === 'success' ? 'bg-green-100 text-green-800 border border-green-300' :
            type === 'error' ? 'bg-red-100 text-red-800 border border-red-300' :
            'bg-blue-100 text-blue-800 border border-blue-300'
        }`;
        alert.textContent = message;
        
        // Add to page
        document.body.appendChild(alert);
        
        // Remove after 3 seconds
        setTimeout(() => {
            alert.remove();
        }, 3000);
    }
}

// Initialize comment system when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.commentSystem = new CommentSystem();
});