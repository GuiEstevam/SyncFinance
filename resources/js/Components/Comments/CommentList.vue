<script setup>
import { computed } from 'vue';
import CommentItem from '@/Components/Comments/CommentItem.vue';

const props = defineProps({
    comments: {
        type: Array,
        required: true,
    },
    currentUserId: {
        type: Number,
        required: true,
    },
});

const emit = defineEmits(['changed']);

const hasComments = computed(() => props.comments && props.comments.length > 0);
</script>

<template>
    <div class="comment-list">
        <div v-if="!hasComments" class="text-center py-8 text-gray-500 dark:text-gray-400">
            <p>Nenhum comentário ainda. Seja o primeiro a comentar!</p>
        </div>
        <div v-else class="space-y-4">
            <CommentItem
                v-for="comment in comments"
                :key="comment.id"
                :comment="comment"
                :current-user-id="currentUserId"
                @changed="emit('changed')"
            />
        </div>
    </div>
</template>
