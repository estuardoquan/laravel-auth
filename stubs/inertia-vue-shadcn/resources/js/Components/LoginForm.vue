<template>
    <form :class="cn('flex flex-col gap-6', props.class)" @submit="submit">
        <FieldGroup>
            <div class="flex flex-col items-center gap-1 text-center">
                <h1 class="text-2xl font-bold">Login to your account</h1>
                <p class="text-sm text-balance text-muted-foreground">
                    Enter your email below to login to your account
                </p>
            </div>
            <Field>
                <FieldLabel for="email">Email</FieldLabel>
                <Input
                    v-model="email"
                    id="email"
                    type="email"
                    placeholder="me@example.com"
                    autocomplete="username"
                    required
                />
            </Field>
            <Field>
                <div class="flex items-center">
                    <FieldLabel for="password">Password</FieldLabel>
                    <a
                        href="#"
                        class="ml-auto text-sm underline-offset-4 hover:underline"
                    >
                        Forgot your password?
                    </a>
                </div>
                <Input
                    v-model="password"
                    id="password"
                    type="password"
                    autocomplete="current-password"
                    required
                />
            </Field>
            <Field>
                <Button type="submit">Login</Button>
                <FieldDescription class="text-center">
                    Don't have an account?
                    <TextLink
                        href="/register"
                        class="underline underline-offset-4"
                        :tabindex="6"
                    >
                        Sign up
                    </TextLink>
                </FieldDescription>
            </Field>
        </FieldGroup>
    </form>
</template>

<script setup lang="ts">
import { ref, type HTMLAttributes, type Ref } from "vue";
import { cn } from "cn";
import { Button } from "@/Components/ui/button";
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
} from "@/Components/ui/field";
import { Input } from "@/Components/ui/input";
import { router } from "@inertiajs/vue3";
import TextLink from "@/Components/TextLink.vue";

const email: Ref<string> = ref("");
const password: Ref<string> = ref("");

function submit(e: Event) {
    e.preventDefault();

    router.post(
        "/login",
        {
            email: email.value,
            password: password.value,
        },
        {
            onFinish: () => {
                email.value = "";
                password.value = "";
            },
        },
    );
}

const props = defineProps<{
    class?: HTMLAttributes["class"];
}>();
</script>
