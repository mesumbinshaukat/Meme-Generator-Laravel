/** @jsxImportSource react */
import React, { useState } from 'react';
import { useLocation, useNavigate, Navigate } from 'react-router-dom';
import {
    Container,
    Stack,
    Title,
    Text,
    Group,
    Paper,
    Textarea,
    Select,
    Button,
    Badge,
    SimpleGrid,
    Image,
    Divider,
    ActionIcon,
    Loader,
    Drawer,
    NumberInput,
} from '@mantine/core';
import { Notifications, notifications } from '@mantine/notifications';
import { AnimatePresence, motion } from 'framer-motion';
import {
    RefreshCcw,
    Share2,
    Download,
    Link,
    ArrowLeft,
    Sparkles,
} from 'lucide-react';
import axios from 'axios';

const mutationOptions = [
    { value: 'variation', label: 'Remix punchline' },
    { value: 'tone-shift', label: 'Shift the mood' },
    { value: 'format-change', label: 'Flip the layout' },
    { value: 'template-swap', label: 'Swap the template' },
];

const MutationCard = ({ mutation, index }) => (
    <motion.div
        initial={{ opacity: 0, y: 20, scale: 0.98 }}
        animate={{ opacity: 1, y: 0, scale: 1 }}
        transition={{ delay: index * 0.05 }}
    >
        <Paper radius="lg" p="md" className="mutation-card" withBorder>
            {mutation.imageUrl ? (
                <Image src={mutation.imageUrl} alt={mutation.caption} radius="md" mb="sm" />
            ) : (
                <Paper p="md" radius="md" withBorder style={{ background: 'rgba(255,255,255,0.03)' }}>
                    <Text size="sm">{mutation.caption}</Text>
                </Paper>
            )}
            <Badge size="sm" variant="gradient" gradient={{ from: 'violet', to: 'cyan' }} mb={6}>
                {mutation.mutationType.replace('-', ' ')}
            </Badge>
            <Text size="sm" c="white" opacity={0.8}>
                {mutation.caption}
            </Text>
        </Paper>
    </motion.div>
);

const ShareDrawer = ({ opened, onClose, state, setState, onShare }) => (
    <Drawer
        opened={opened}
        onClose={onClose}
        title="Share this meme"
        padding="xl"
        radius="xl"
        position="right"
        size="md"
    >
        <Stack gap="lg">
            <Text c="dimmed" size="sm">
                Generate an expiring link backed by the Laravel share service. Perfect for social drops or internal reviews.
            </Text>
            <NumberInput
                label="Expires in (seconds)"
                description="Pick between 1 hour and 30 days"
                min={3600}
                max={2592000}
                value={state.expiresIn}
                onChange={(value) => setState((prev) => ({ ...prev, expiresIn: Number(value) }))}
            />
            <Button
                leftSection={<Share2 size={18} />}
                radius="xl"
                loading={state.loading}
                onClick={onShare}
            >
                Create share link
            </Button>
            {state.link && (
                <Stack gap="xs">
                    <Text size="sm" fw={600}>
                        Share URL
                    </Text>
                    <Group gap="sm">
                        <Text size="sm" style={{ wordBreak: 'break-all' }}>
                            {state.link}
                        </Text>
                        <ActionIcon
                            variant="light"
                            aria-label="Copy share url"
                            onClick={() => navigator.clipboard.writeText(state.link)}
                        >
                            <Link size={16} />
                        </ActionIcon>
                    </Group>
                    <Text size="xs" c="dimmed">
                        Expires at: {state.expiresAt ?? 'never'}
                    </Text>
                </Stack>
            )}
        </Stack>
    </Drawer>
);

const Result = () => {
    const location = useLocation();
    const navigate = useNavigate();
    const currentMeme = location.state?.meme;

    const [feedback, setFeedback] = useState('');
    const [mutationType, setMutationType] = useState('variation');
    const [status, setStatus] = useState('idle');
    const [mutations, setMutations] = useState([]);

    const [shareDrawerOpened, setShareDrawerOpened] = useState(false);
    const [shareState, setShareState] = useState({
        loading: false,
        expiresIn: 86400,
        link: null,
        expiresAt: null,
    });

    // If no meme in state, redirect to home
    if (!currentMeme) {
        return <Navigate to="/" replace />;
    }

    const handleEvolve = async () => {
        setStatus('evolving');
        try {
            const { data } = await axios.post('/api/memes/evolve', {
                memeId: currentMeme.id,
                mutationType,
                feedback: feedback || undefined,
            });

            setMutations(
                (data.mutations ?? []).map((mutation) => ({
                    ...mutation,
                    mutationType,
                }))
            );

            notifications.show({
                title: 'Evolution complete',
                message: `Spawned ${data.mutations?.length ?? 0} variants`,
                color: 'cyan',
            });
        } catch (error) {
            notifications.show({
                title: 'Evolution failed',
                message: error.response?.data?.error ?? error.message,
                color: 'red',
            });
        } finally {
            setStatus('idle');
        }
    };

    const handleDownload = () => {
        if (currentMeme?.imageUrl) {
            const link = document.createElement('a');
            link.href = currentMeme.imageUrl;
            link.download = `meme-${currentMeme.id}.jpg`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    };

    const handleShare = async () => {
        setShareState((prev) => ({ ...prev, loading: true }));
        try {
            const { data } = await axios.post('/api/share', {
                memeId: currentMeme.id,
                expiresIn: shareState.expiresIn,
            });
            const link = `${window.location.origin}/share/${data.shareId}`;
            setShareState((prev) => ({
                ...prev,
                loading: false,
                link,
                expiresAt: data.expiresAt ?? 'never',
            }));
            notifications.show({
                title: 'Share link created',
                message: 'Drop it anywhere—access counts & expiry are enforced by Laravel.',
                color: 'green',
            });
        } catch (error) {
            setShareState((prev) => ({ ...prev, loading: false }));
            notifications.show({
                title: 'Share failed',
                message: error.response?.data?.error ?? error.message,
                color: 'red',
            });
        }
    };

    return (
        <div className="gradient-backdrop">
            <Notifications position="top-right" />
            <Container size="xl" py="xl">
                <Button
                    variant="subtle"
                    color="gray"
                    mb="lg"
                    leftSection={<ArrowLeft size={16} />}
                    onClick={() => navigate('/')}
                >
                    Back to Generator
                </Button>

                <SimpleGrid cols={{ base: 1, lg: 2 }} spacing="xl">
                    <Paper radius="xl" p="xl" className="glass-panel">
                        <Group justify="space-between" mb="md">
                            <Title order={3}>Live canvas</Title>
                            <Group gap="xs">
                                <ActionIcon variant="light" radius="xl" onClick={handleDownload} disabled={!currentMeme?.imageUrl}>
                                    <Download size={16} />
                                </ActionIcon>
                                <ActionIcon
                                    variant="light"
                                    radius="xl"
                                    onClick={() => setShareDrawerOpened(true)}
                                >
                                    <Share2 size={16} />
                                </ActionIcon>
                            </Group>
                        </Group>
                        <Stack gap="md">
                            {currentMeme.imageUrl ? (
                                <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }}>
                                    <Image src={currentMeme.imageUrl} alt={currentMeme.caption} radius="lg" />
                                </motion.div>
                            ) : (
                                <Paper p="lg" radius="lg" withBorder>
                                    <Text size="lg" fw={600} c="black" style={{ whiteSpace: 'pre-wrap' }}>
                                        {currentMeme.caption.replace(/\\n/g, '\n')}
                                    </Text>
                                    {currentMeme.idea && (
                                        <Text size="sm" c="dimmed" mt="xs" style={{ color: '#495057' }}>
                                            Idea spark: {currentMeme.idea}
                                        </Text>
                                    )}
                                </Paper>
                            )}
                            <Divider variant="dashed" />
                            <Stack gap={6}>
                                <Text fw={600} c="white">{currentMeme.templateName}</Text>
                                <Text size="sm" c="dimmed" style={{ color: 'rgba(255,255,255,0.7)' }}>
                                    {currentMeme.caption.replace(/\\n/g, '\n')}
                                </Text>
                            </Stack>
                        </Stack>
                    </Paper>

                    <Paper radius="xl" p="xl" className="glass-panel">
                        <Stack gap="md">
                            <Title order={4}>Mutation studio</Title>
                            <Select
                                label="Mutation strategy"
                                value={mutationType}
                                onChange={setMutationType}
                                data={mutationOptions}
                                comboboxProps={{ classNames: { dropdown: 'glass-dropdown' } }}
                                styles={{ 
                                    input: { background: 'rgba(0,0,0,0.3)', color: 'white', border: '1px solid rgba(255,255,255,0.2)' }, 
                                    label: { color: 'white' },
                                }}
                            />
                            <Textarea
                                label="Feedback (optional)"
                                placeholder="Tell the AI what to amplify or tone down"
                                minRows={3}
                                value={feedback}
                                onChange={(event) => setFeedback(event.currentTarget.value)}
                                styles={{ input: { background: 'rgba(0,0,0,0.3)', color: 'white' }, label: { color: 'white' } }}
                            />
                            <Button
                                variant="gradient"
                                gradient={{ from: '#4dd0e1', to: '#7b5bff' }}
                                radius="xl"
                                leftSection={
                                    status === 'evolving' ? <Loader size="xs" color="white" /> : <RefreshCcw size={16} />
                                }
                                loading={status === 'evolving'}
                                onClick={handleEvolve}
                            >
                                Evolve current meme
                            </Button>
                        </Stack>

                        <Divider my="lg" />

                        <Group justify="space-between" mb="lg">
                            <Title order={4}>Mutation gallery</Title>
                            {mutations.length > 0 && (
                                <Badge variant="light" color="cyan">
                                    {mutations.length} variants
                                </Badge>
                            )}
                        </Group>
                        {mutations.length === 0 ? (
                            <Text c="dimmed">No mutations yet. Run the evolution engine to branch.</Text>
                        ) : (
                            <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
                                <AnimatePresence>
                                    {mutations.map((mutation, index) => (
                                        <MutationCard mutation={mutation} index={index} key={mutation.id} />
                                    ))}
                                </AnimatePresence>
                            </SimpleGrid>
                        )}
                    </Paper>
                </SimpleGrid>
            </Container>

            <ShareDrawer
                opened={shareDrawerOpened}
                onClose={() => setShareDrawerOpened(false)}
                state={shareState}
                setState={setShareState}
                onShare={handleShare}
            />
        </div>
    );
};

export default Result;
