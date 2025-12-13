import React, { useEffect, useState } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { Container, Paper, Stack, Title, Text, Image, Button, Loader, Group, Badge } from '@mantine/core';
import { Sparkles } from 'lucide-react';
import axios from 'axios';

const SharedMeme = () => {
    const { shareId } = useParams();
    const navigate = useNavigate();
    const [meme, setMeme] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchMeme = async () => {
            try {
                const { data } = await axios.get(`/api/share/${shareId}`);
                setMeme(data.meme);
            } catch (err) {
                setError(err.response?.data?.error ?? 'This link has expired or is invalid.');
            } finally {
                setLoading(false);
            }
        };

        fetchMeme();
    }, [shareId]);

    if (loading) {
        return (
            <div className="gradient-backdrop" style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', minHeight: '100vh' }}>
                <Loader color="white" type="bars" />
            </div>
        );
    }

    if (error) {
        return (
            <div className="gradient-backdrop">
                <Container size="sm" py="xl" pt={120}>
                    <Paper p="xl" radius="xl" className="glass-panel" style={{ textAlign: 'center' }}>
                        <Title order={2} c="red.3" mb="md">Link Expired</Title>
                        <Text c="white" mb="xl">{error}</Text>
                        <Button onClick={() => navigate('/')} variant="light" color="gray" radius="xl">
                            Create your own meme
                        </Button>
                    </Paper>
                </Container>
            </div>
        );
    }

    return (
        <div className="gradient-backdrop">
            <Container size="md" py="xl" pt={80}>
                <Paper radius="xl" p="xl" className="glass-panel">
                    <Stack gap="lg" align="center">
                        <Badge variant="gradient" gradient={{ from: 'violet', to: 'cyan' }} size="lg">
                            Shared Meme
                        </Badge>
                        
                        {meme.imageUrl ? (
                            <Image src={meme.imageUrl} alt={meme.altText} radius="lg" />
                        ) : (
                            <Paper p="xl" radius="lg" withBorder style={{ width: '100%', background: 'white' }}>
                                <Text size="xl" fw={800} c="black" style={{ whiteSpace: 'pre-wrap', textAlign: 'center' }}>
                                    {meme.caption}
                                </Text>
                            </Paper>
                        )}

                        <Stack gap={4} align="center">
                            <Text c="white" fw={600} size="lg">{meme.templateName}</Text>
                            <Text c="dimmed" size="sm">{meme.caption}</Text>
                        </Stack>

                        <Button 
                            leftSection={<Sparkles size={16} />}
                            variant="gradient" 
                            gradient={{ from: '#ff8177', to: '#ffb347' }}
                            size="lg" 
                            radius="xl"
                            onClick={() => navigate('/')}
                        >
                            Make your own
                        </Button>
                    </Stack>
                </Paper>
            </Container>
        </div>
    );
};

export default SharedMeme;
