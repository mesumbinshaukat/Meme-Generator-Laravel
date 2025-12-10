/** @jsxImportSource react */
import React from 'react';
import { useMemo, useState } from 'react';
import {
    MantineProvider,
    Container,
    Stack,
    Title,
    Text,
    Group,
    Paper,
    TextInput,
    Textarea,
    Select,
    SegmentedControl,
    Switch,
    Button,
    Badge,
    SimpleGrid,
    Image,
    Divider,
    ActionIcon,
    Loader,
    Drawer,
    NumberInput,
    ScrollArea,
    Tooltip,
} from '@mantine/core';
import { Notifications, notifications } from '@mantine/notifications';
import { AnimatePresence, motion } from 'framer-motion';
import {
    Sparkles,
    RefreshCcw,
    Share2,
    History,
    Download,
    Link,
    WandSparkles,
    FlaskConical,
} from 'lucide-react';
import axios from 'axios';

// Configure axios
axios.defaults.baseURL = 'http://127.0.0.1:8000/api';
axios.defaults.withCredentials = true;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const toneOptions = [
    { value: 'funny', label: 'Chaotic Funny', description: 'Playful punchlines with meme-native chaos.' },
    { value: 'sarcastic', label: 'Deadpan Sarcasm', description: 'Dry humor with maximal side-eye energy.' },
    { value: 'wholesome', label: 'Cozy Wholesome', description: 'Gentle, uplifting & internet-approved.' },
    { value: 'dark', label: 'Spicy Dark', description: 'Bold satire with safeguards enabled.' },
    { value: 'random', label: 'Glitch Random', description: 'Absurdist shower-thought territory.' },
];

const mutationOptions = [
    { value: 'variation', label: 'Remix punchline' },
    { value: 'tone-shift', label: 'Shift the mood' },
    { value: 'format-change', label: 'Flip the layout' },
    { value: 'template-swap', label: 'Swap the template' },
];

const templateSpotlight = [
    {
        id: 'drake',
        name: 'Drake Hotline',
        mood: 'Binary choices',
        gradient: ['#ff9a9e', '#fad0c4'],
        description: 'Perfect for comparing good/bad takes with dramatic flair.',
    },
    {
        id: 'distracted-boyfriend',
        name: 'Distracted BF',
        mood: 'Decision paralysis',
        gradient: ['#a18cd1', '#fbc2eb'],
        description: 'Use for priority swaps & spicy side quests.',
    },
    {
        id: 'two-buttons',
        name: 'Two Buttons',
        mood: 'Panic decisions',
        gradient: ['#f6d365', '#fda085'],
        description: 'Highlight dilemmas & impossible product choices.',
    },
    {
        id: 'expanding-brain',
        name: 'Expanding Brain',
        mood: 'Galaxy brain',
        gradient: ['#5ee7df', '#b490ca'],
        description: 'Escalate ideas from basic to enlightened chaos.',
    },
];

const languages = [
    { value: 'en', label: 'English' },
    { value: 'es', label: 'Spanish' },
    { value: 'fr', label: 'French' },
    { value: 'de', label: 'German' },
    { value: 'jp', label: 'Japanese' },
];

const StatCard = ({ label, value, icon: Icon, accent }) => (
    <Paper
        p="lg"
        radius="xl"
        className="stat-card"
        style={{
            border: `1px solid ${accent}`,
            background: 'rgba(12, 12, 29, 0.65)',
            backdropFilter: 'blur(14px)',
        }}
    >
        <Group justify="space-between">
            <div>
                <Text size="xs" c="dimmed" tt="uppercase" fw={700} mb={4}>
                    {label}
                </Text>
                <Title order={3} c="white">
                    {value}
                </Title>
            </div>
            <div className="stat-icon" style={{ background: accent }}>
                <Icon size={22} color="#050505" />
            </div>
        </Group>
    </Paper>
);

const TemplateCard = ({ template, active, onSelect }) => (
    <motion.div whileHover={{ y: -6, scale: 1.01 }} transition={{ type: 'spring', stiffness: 260, damping: 18 }}>
        <Paper
            withBorder
            radius="xl"
            p="lg"
            style={{
                cursor: 'pointer',
                background: active ? 'rgba(255,255,255,0.12)' : 'rgba(11,17,34,0.75)',
                borderColor: active ? 'rgba(255,255,255,0.45)' : 'rgba(255,255,255,0.08)',
                boxShadow: active ? '0 15px 40px rgba(0,0,0,0.35)' : 'none',
            }}
            onClick={() => onSelect(template.id === active ? null : template.id)}
        >
            <Stack gap="xs">
                <Group justify="space-between" align="center">
                    <Text fw={600} c="white">
                        {template.name}
                    </Text>
                    <Badge variant="light" color="gray" radius="md">
                        {template.mood}
                    </Badge>
                </Group>
                <Text size="sm" c="white" opacity={0.75}>
                    {template.description}
                </Text>
                <div
                    className="template-gradient"
                    style={{
                        background: `linear-gradient(135deg, ${template.gradient[0]}, ${template.gradient[1]})`,
                    }}
                />
            </Stack>
        </Paper>
    </motion.div>
);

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

const HistoryPill = ({ meme, onSelect }) => (
    <Tooltip label="Recall this meme" withArrow>
        <Paper
            radius="xl"
            px="lg"
            py="sm"
            className="history-pill"
            onClick={() => onSelect(meme)}
            style={{ cursor: 'pointer' }}
        >
            <Group gap="xs">
                <History size={16} />
                <Text size="sm" fw={500}>
                    {meme.templateName || 'Freestyle'}
                </Text>
            </Group>
            <Text size="xs" c="white" opacity={0.6}>
                {meme.caption.slice(0, 48)}
                {meme.caption.length > 48 ? '…' : ''}
            </Text>
        </Paper>
    </Tooltip>
);

const Hero = ({ onSurprise }) => (
    <Paper radius="xl" p="xl" className="hero-panel">
        <Group justify="space-between" align="flex-start">
            <Stack gap={8}>
                <Badge size="lg" radius="lg" leftSection={<Sparkles size={16} />}>
                    Evo Meme Lab
                </Badge>
                <Title order={1} c="white" fw={600} style={{ fontSize: 'clamp(2.5rem, 5vw, 3.5rem)' }}>
                    Spin up intelligent memes with cinematic polish.
                </Title>
                <Text size="lg" c="white" opacity={0.75} maw={620}>
                    Blend AI captions, pro template layouts, session tracking, evolution trees, and shareable labs—without ever
                    leaving Laravel.
                </Text>
                <Group mt="md">
                    <Button
                        size="lg"
                        radius="xl"
                        leftSection={<WandSparkles size={18} />}
                        onClick={onSurprise}
                        variant="gradient"
                        gradient={{ from: '#ff8177', to: '#ffb347' }}
                    >
                        Surprise me
                    </Button>
                    <Button size="lg" radius="xl" variant="outline" color="gray">
                        View API Docs
                    </Button>
                </Group>
            </Stack>
            <div className="hero-visual" aria-hidden />
        </Group>
    </Paper>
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

const App = () => {
    const [prompt, setPrompt] = useState('');
    const [tone, setTone] = useState('funny');
    const [language, setLanguage] = useState('en');
    const [templateId, setTemplateId] = useState(null);
    const [generateImage, setGenerateImage] = useState(true);
    const [feedback, setFeedback] = useState('');
    const [mutationType, setMutationType] = useState('variation');

    const [status, setStatus] = useState('idle');
    const [currentMeme, setCurrentMeme] = useState(null);
    const [history, setHistory] = useState([]);
    const [mutations, setMutations] = useState([]);
    const [lastLatency, setLastLatency] = useState(null);

    const [shareDrawerOpened, setShareDrawerOpened] = useState(false);
    const [shareState, setShareState] = useState({
        loading: false,
        expiresIn: 86400,
        link: null,
        expiresAt: null,
    });

    const stats = useMemo(
        () => [
            {
                label: 'Memes Authored',
                value: (history.length + (currentMeme ? 1 : 0)).toString().padStart(2, '0'),
                icon: Sparkles,
                accent: '#7b5bff',
            },
            {
                label: 'Evolution Mutations',
                value: mutations.length.toString().padStart(2, '0'),
                icon: RefreshCcw,
                accent: '#4dd0e1',
            },
            {
                label: 'Latency (ms)',
                value: lastLatency ?? '—',
                icon: FlaskConical,
                accent: '#ffb347',
            },
        ],
        [history.length, currentMeme, mutations.length, lastLatency]
    );

    const selectedTone = toneOptions.find((option) => option.value === tone);

    const normalizeMeme = (payload, extra = {}) => ({
        id: payload.id,
        caption: payload.caption,
        imageUrl: payload.imageUrl ?? payload.image_url ?? null,
        templateId: payload.templateId ?? payload.template_id ?? null,
        templateName: payload.templateName ?? payload.template_name ?? 'Custom Template',
        textOnly: payload.textOnly ?? extra.textOnly ?? false,
        idea: payload.memeIdea ?? payload.idea ?? null,
    });

    const pushHistory = (meme) => {
        setHistory((prev) => {
            const next = [meme, ...prev];
            return next.slice(0, 8);
        });
    };

    const handleGenerate = async () => {
        if (!prompt.trim()) {
            notifications.show({
                title: 'Prompt missing',
                message: 'Write a tiny scenario, product insight, or chaotic thought first.',
                color: 'yellow',
            });
            return;
        }

        setStatus('generating');
        setMutations([]);

        try {
            const { data } = await axios.post('/api/memes/generate', {
                prompt: prompt.trim(),
                tone,
                language,
                templateId,
                generateImageMode: generateImage,
            });

            const meme = normalizeMeme(
                data.meme,
                data.textOnly
                    ? {
                          textOnly: true,
                          idea: data.meme?.memeIdea ?? null,
                      }
                    : {}
            );

            setCurrentMeme(meme);
            pushHistory(meme);
            setLastLatency(data.generationTime ?? null);

            notifications.show({
                title: 'Meme ready',
                message: meme.textOnly ? 'Caption ideated. Toggle visuals to render imagery.' : 'Fresh pixels deployed.',
                color: 'green',
            });
        } catch (error) {
            notifications.show({
                title: 'Generation failed',
                message: error.response?.data?.error ?? error.message,
                color: 'red',
            });
        } finally {
            setStatus('idle');
        }
    };

    const handleEvolve = async () => {
        if (!currentMeme) {
            notifications.show({
                title: 'No seed meme yet',
                message: 'Generate something first so the evolution engine has a branch to mutate.',
                color: 'yellow',
            });
            return;
        }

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

            setLastLatency(data.generationTime ?? null);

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
        if (!currentMeme) return;

        setShareState((prev) => ({ ...prev, loading: true }));

        try {
            const { data } = await axios.post('/api/share', {
                memeId: currentMeme.id,
                expiresIn: shareState.expiresIn,
            });

            const link = `${window.location.origin}/api/share/${data.shareId}`;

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

    const randomizePrompt = () => {
        const seeds = [
            'Hot take about AI interns organizing chaotic dashboards',
            'Productivity tips for developers who only ship memes',
            'Marketing update when the app is still down',
            'Release notes for a sentient coffee machine',
            'Daily standup when the roadmap is vaporware',
        ];

        const randomPrompt = seeds[Math.floor(Math.random() * seeds.length)];
        setPrompt(randomPrompt);
    };

    return (
        <MantineProvider
            theme={{
                fontFamily: "'Space Grotesk', var(--font-sans)",
                primaryColor: 'violet',
                defaultRadius: 'lg',
                colors: {
                    violet: [
                        '#f3edff',
                        '#d7caff',
                        '#bea4ff',
                        '#a47eff',
                        '#8b58ff',
                        '#713fdb',
                        '#572fb0',
                        '#3e1f86',
                        '#25105d',
                        '#0d0336',
                    ],
                },
            }}
            withCssVariables
        >
            <Notifications position="top-right" />
            <div className="gradient-backdrop">
                <Container size="xl" py="xl">
                    <Stack gap="xl">
                        <Hero onSurprise={randomizePrompt} />

                        <SimpleGrid cols={{ base: 1, md: 3 }} spacing="lg">
                            {stats.map((stat) => (
                                <StatCard key={stat.label} {...stat} />
                            ))}
                        </SimpleGrid>

                        <Paper radius="xl" p="xl" className="glass-panel">
                            <SimpleGrid cols={{ base: 1, lg: 2 }} spacing="xl">
                                <Stack gap="md">
                                    <Group justify="space-between" align="center">
                                        <Title order={3}>Prompt Lab</Title>
                                        <Button
                                            variant="subtle"
                                            size="compact-md"
                                            onClick={randomizePrompt}
                                            leftSection={<Sparkles size={16} />}
                                        >
                                            Inspire me
                                        </Button>
                                    </Group>
                                    <Textarea
                                        label="Describe the meme you want"
                                        placeholder="Ex: Customer success explaining the difference between 'beta' and 'production'..."
                                        minRows={4}
                                        value={prompt}
                                        onChange={(event) => setPrompt(event.currentTarget.value)}
                                    />
                                    <Select
                                        label="Language"
                                        data={languages}
                                        value={language}
                                        onChange={setLanguage}
                                    />
                                    <SegmentedControl
                                        value={tone}
                                        onChange={setTone}
                                        data={toneOptions.map((option) => ({
                                            label: option.label,
                                            value: option.value,
                                        }))}
                                    />
                                    {selectedTone && (
                                        <Text size="sm" c="dimmed">
                                            {selectedTone.description}
                                        </Text>
                                    )}
                                    <Switch
                                        checked={generateImage}
                                        onChange={(event) => setGenerateImage(event.currentTarget.checked)}
                                        label="Render image immediately"
                                    />
                                    <Button
                                        size="lg"
                                        radius="xl"
                                        leftSection={
                                            status === 'generating' ? <Loader size="xs" color="white" /> : <Sparkles size={18} />
                                        }
                                        loading={status === 'generating'}
                                        onClick={handleGenerate}
                                    >
                                        Generate meme
                                    </Button>
                                </Stack>
                                <Stack gap="md">
                                    <Group justify="space-between">
                                        <Title order={4}>Template power-ups</Title>
                                        <Text size="sm" c="dimmed">
                                            Optional
                                        </Text>
                                    </Group>
                                    <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
                                        {templateSpotlight.map((template) => (
                                            <TemplateCard
                                                key={template.id}
                                                template={template}
                                                active={templateId === template.id}
                                                onSelect={setTemplateId}
                                            />
                                        ))}
                                    </SimpleGrid>
                                </Stack>
                            </SimpleGrid>
                        </Paper>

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
                                            disabled={!currentMeme}
                                        >
                                            <Share2 size={16} />
                                        </ActionIcon>
                                    </Group>
                                </Group>
                                {currentMeme ? (
                                    <Stack gap="md">
                                        {currentMeme.imageUrl ? (
                                            <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }}>
                                                <Image src={currentMeme.imageUrl} alt={currentMeme.caption} radius="lg" />
                                            </motion.div>
                                        ) : (
                                            <Paper p="lg" radius="lg" withBorder>
                                                <Text size="lg" fw={600}>
                                                    {currentMeme.caption}
                                                </Text>
                                                {currentMeme.idea && (
                                                    <Text size="sm" c="dimmed" mt="xs">
                                                        Idea spark: {currentMeme.idea}
                                                    </Text>
                                                )}
                                            </Paper>
                                        )}
                                        <Divider variant="dashed" />
                                        <Stack gap={6}>
                                            <Text fw={600}>{currentMeme.templateName}</Text>
                                            <Text size="sm" c="dimmed">
                                                {currentMeme.caption}
                                            </Text>
                                        </Stack>
                                    </Stack>
                                ) : (
                                    <Stack align="center" justify="center" py="xl">
                                        <Loader color="violet" />
                                        <Text c="dimmed" ta="center">
                                            Your meme lab is idle. Prompt the AI to spin something up.
                                        </Text>
                                    </Stack>
                                )}
                            </Paper>
                            <Paper radius="xl" p="xl" className="glass-panel">
                                <Stack gap="md">
                                    <Title order={4}>Mutation studio</Title>
                                    <Select
                                        label="Mutation strategy"
                                        value={mutationType}
                                        onChange={setMutationType}
                                        data={mutationOptions}
                                    />
                                    <Textarea
                                        label="Feedback (optional)"
                                        placeholder="Tell the AI what to amplify or tone down"
                                        minRows={3}
                                        value={feedback}
                                        onChange={(event) => setFeedback(event.currentTarget.value)}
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
                            </Paper>
                        </SimpleGrid>

                        <Paper radius="xl" p="xl" className="glass-panel">
                            <Group justify="space-between" mb="lg">
                                <Title order={3}>Mutation gallery</Title>
                                {mutations.length > 0 && (
                                    <Badge variant="light" color="cyan">
                                        {mutations.length} variants
                                    </Badge>
                                )}
                            </Group>
                            {mutations.length === 0 ? (
                                <Text c="dimmed">No mutations yet. Run the evolution engine to branch from your last meme.</Text>
                            ) : (
                                <SimpleGrid cols={{ base: 1, sm: 2, lg: 3 }} spacing="lg">
                                    <AnimatePresence>
                                        {mutations.map((mutation, index) => (
                                            <MutationCard mutation={mutation} index={index} key={mutation.id} />
                                        ))}
                                    </AnimatePresence>
                                </SimpleGrid>
                            )}
                        </Paper>

                        <Paper radius="xl" p="xl" className="glass-panel">
                            <Group justify="space-between" mb="md">
                                <Title order={4}>Session timeline</Title>
                                <Text size="sm" c="dimmed">
                                    Every meme request is persisted via Laravel sessions.
                                </Text>
                            </Group>
                            {history.length === 0 ? (
                                <Text c="dimmed">Once you generate memes, recent history will appear here.</Text>
                            ) : (
                                <ScrollArea h={140} type="auto">
                                    <Group gap="md">
                                        {history.map((meme) => (
                                            <HistoryPill key={meme.id} meme={meme} onSelect={setCurrentMeme} />
                                        ))}
                                    </Group>
                                </ScrollArea>
                            )}
                        </Paper>
                    </Stack>
                </Container>
            </div>

            <ShareDrawer
                opened={shareDrawerOpened && Boolean(currentMeme)}
                onClose={() => setShareDrawerOpened(false)}
                state={shareState}
                setState={setShareState}
                onShare={handleShare}
            />
        </MantineProvider>
    );
};

export default App;
