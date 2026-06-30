<script setup lang="ts">
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { csrfHeader } from '@/lib/csrf';

const props = defineProps<{
    eventId: string;
    eventTitle: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    registered: [attendeesCount: number];
}>();

const name = ref('');
const email = ref('');
const submitting = ref(false);
const error = ref<string | null>(null);
const success = ref(false);

async function submit() {
    submitting.value = true;
    error.value = null;

    try {
        const response = await fetch(`/events/${props.eventId}/attendees`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...csrfHeader(),
            },
            body: JSON.stringify({ name: name.value, email: email.value }),
        });

        if (!response.ok) {
            error.value =
                'Something went wrong. Please check your details and try again.';

            return;
        }

        const payload = await response.json();
        success.value = true;
        emit('registered', payload.attendees_count);
    } catch {
        error.value = 'Something went wrong. Please try again.';
    } finally {
        submitting.value = false;
    }
}

function reset() {
    name.value = '';
    email.value = '';
    error.value = null;
    success.value = false;
}
</script>

<template>
    <Dialog @update:open="(open) => !open && reset()">
        <DialogTrigger as-child>
            <Button size="sm" :disabled="disabled">I'm interested</Button>
        </DialogTrigger>
        <DialogContent>
            <template v-if="!success">
                <DialogHeader>
                    <DialogTitle>RSVP to {{ eventTitle }}</DialogTitle>
                    <DialogDescription
                        >We'll email you a confirmation and remind you as the
                        date gets closer.</DialogDescription
                    >
                </DialogHeader>

                <form class="grid gap-4 py-2" @submit.prevent="submit">
                    <div class="grid gap-2">
                        <Label for="rsvp-name">Name</Label>
                        <Input
                            id="rsvp-name"
                            v-model="name"
                            required
                            placeholder="Ada Lovelace"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="rsvp-email">Email</Label>
                        <Input
                            id="rsvp-email"
                            v-model="email"
                            type="email"
                            required
                            placeholder="ada@example.com"
                        />
                    </div>
                    <p v-if="error" class="text-sm text-destructive">
                        {{ error }}
                    </p>

                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="secondary"
                                >Cancel</Button
                            >
                        </DialogClose>
                        <Button type="submit" :disabled="submitting">
                            {{ submitting ? 'Submitting…' : 'Confirm RSVP' }}
                        </Button>
                    </DialogFooter>
                </form>
            </template>

            <template v-else>
                <DialogHeader>
                    <DialogTitle>You're on the list!</DialogTitle>
                    <DialogDescription
                        >A confirmation email is on its way to
                        {{ email }}.</DialogDescription
                    >
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button>Done</Button>
                    </DialogClose>
                </DialogFooter>
            </template>
        </DialogContent>
    </Dialog>
</template>
