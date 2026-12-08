<template>
    <div class="flex h-screen w-full items-center justify-center px-4">
        <Card class="mx-auto w-sm">
            <CardHeader>
                <CardTitle class="text-2xl"> Authorize </CardTitle>
                <CardDescription> Please confirm: </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="flex justify-around">
                    <Button class="w-2/5" @click="approve">Approve</Button>
                    <Button class="w-2/5" @click="deny">Deny</Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>

<script setup lang="ts">
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/Components/ui/card";

import { Button } from "@/Components/ui/button";
import { router } from "@inertiajs/vue3";

interface Props {
    client: {
        id: string;
        name: string;
    };
    scopes: {
        id: string;
        description: string;
    }[];
    authToken: string;
}

const { authToken } = defineProps<Props>();

const url: string = "/oauth/authorize";

const data = {
    auth_token: authToken,
};

function approve(e: Event) {
    e.preventDefault();

    router.post(url, data, {
        preserveState: false,
    });
}

function deny(e: Event) {
    e.preventDefault();

    router.delete(url, {
        data,
    });
}
</script>
